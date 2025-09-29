<?php declare(strict_types=1);
/*
 * This file is part of the Gabbro Project: https://github.com/Gabbro-PHP
 *
 * Copyright (c) 2025 Daniel Bergløv, License: MIT
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy of this software
 * and associated documentation files (the "Software"), to deal in the Software without restriction,
 * including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense,
 * and/or sell copies of the Software, and to permit persons to whom the Software is furnished to do so,
 * subject to the following conditions:
 *
 * The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.
 *
 * THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO
 * THE WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT.
 * IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY,
 * WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR
 * THE USE OR OTHER DEALINGS IN THE SOFTWARE.
 */

namespace gabbro\auth;

use gabbro\exception\DatasetException;
use Throwable;

/**
 * File-based implementation of {@see SessionRegistry}.
 *
 * This registry persists session data to files in a configurable directory.
 * Each session is stored as a serialized PHP array in a file named `sess_<id>`.
 *
 * Features:
 *  - Loads existing session data automatically if a file exists for the given session ID.
 *  - Updates the file modification time (`touch`) on access to prevent premature cleanup.
 *  - Tracks a SHA-256 signature of the serialized data to avoid unnecessary writes.
 *  - Includes a probabilistic garbage collection pass (~1% chance on construction) that
 *    removes expired session files based on their modification time plus `$expires`.
 */
class FileSessionRegistry extends VolatileSessionRegistry {

    /** 
     * @ignore
     *
     * @var string
     */
    protected string $file;

    /** 
     * @ignore
     *
     * @var string|null
     */
    protected string|null $signature = null;

    /**
     * Create a new file-backed session registry.
     *
     * If an existing session file is found, it will be loaded, its data unserialized,
     * and its modification time updated. If the file is missing, a new session file will
     * be created on the first {@see FileSessionRegistry::save()}.
     *
     * @param string|null $sessid       Optional session ID. If not provided, one will be generated.
     * @param string|null $directory    The directory to store session files in.
     *                                  Defaults to `session_save_path()`.
     * @param int $expires              Session expiration time in seconds.
     *                                  Expired files may be removed during garbage collection.
     *
     * @throws DatasetException                If the session directory cannot be created,
     *                                  or if an existing file cannot be deleted during GC.
     */
    public function __construct(string|null $sessid = null, string|null $directory = null, int $expires = 86400) {
        parent::__construct($sessid);
        
        if (empty($directory)) {
            $directory = session_save_path();
            
            if ($directory === false) {
                throw new DatasetException("Could not get the default session save path");
            }
        }
        
        if (!is_dir($directory)
                && !mkdir($directory, 0770)) {

            throw new DatasetException("Missing session directory '".$directory."'");
        }
        
        $this->file = sprintf("%s/sess_%s", realpath($directory) ?: $directory, $this->id);
        
        if (is_file($this->file)) {
            $content = file_get_contents($this->file);

            if ($content !== false) {
                $this->signature = hash("sha256", $content);
                
                // Update timestamp
                touch($this->file);
                
                try {
                    /** @var array<string,mixed>|false */
                    $content = unserialize($content);

                    if (is_array($content)) {
                        $this->data = $content;
                    }

                } catch (Throwable $e) {}
            }
        }
        
        // Do some cleanup
        if ($expires > 0 && (mt_rand() / mt_getrandmax()) < 0.01 && $handle = opendir($directory)) {
            $time = time();
            
            while ($file = readdir($handle)) {
                if (substr($file, 0, 5) == "sess_") {
                    $file = sprintf("%s/%s", $directory, (string) $file);

                    if ((filemtime($file) + $expires) < $time
                                && !unlink($file)) {

                        throw new DatasetException("Failed removing session files during gc");
                    }
                }
            }
        }
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {VolatileSessionRegistry::set()}
     */
    public function save(): void {
        $data = serialize($this->data);
        $signature = hash("sha256", $data);

        if (strcmp($signature, $this->signature ?? "") !== 0) {
            $this->signature = $signature;

            if (!file_put_contents($this->file, $data)) {
                throw new DatasetException("Failed to write session data to file");
            }
        }
    }
}


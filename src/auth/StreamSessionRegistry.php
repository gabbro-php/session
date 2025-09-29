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
use gabbro\io\Stream;
use Throwable;

/**
 * Stream-based implementation of {@see SessionRegistry}.
 *
 * This registry stores session data in a {@see Stream} object rather than memory or files.
 * It supports any stream that implements readable/writable semantics.
 *
 * Features:
 *  - Loads existing session data by reading and unserializing the entire stream on construction.
 *  - Tracks a SHA-256 signature of the serialized session data to avoid redundant writes.
 *  - Requires the underlying stream to be readable. Writes are only attempted if the stream
 *    is also writable (and preferably seekable/movable).
 */
class StreamSessionRegistry extends BaseSessionRegistry {

    /** 
     * @ignore
     *
     * @var Stream
     */
    protected Stream $stream;
    
    /** 
     * @ignore
     *
     * @var string|null
     */
    protected string|null $signature = null;


    /**
     * Create a new stream-backed session registry.
     *
     * Reads the entire content of the provided stream and attempts to unserialize it
     * into the session data array. If the content is not a valid serialized array,
     * the session starts empty.
     *
     * @param Stream $stream    The stream to use for session storage.
     *
     * @throws DatasetException If the stream is not readable,
     *                          or if it cannot be reset when required.
     */
    public function __construct(Stream $stream) {
        if (!$stream->isReadable()) {
            throw new DatasetException("Cannot use a non-readable stream");
            
        } else if ($stream->isMovable()) {
            $stream->moveTo(0);
        }
        
        $content = $stream->readAll();
        
        $this->stream = $stream;
        $this->signature = hash("sha256", $content);
        
        try {
            /** @var array<string,mixed>|false */
            $content = unserialize($content);

            if (is_array($content)) {
                $this->data = $content;
            }

        } catch (Throwable $e) {}
    }
    
    /**
     * {@inheritdoc}
     *
     * @override {SessionRegistry::set()}
     */
    public function save(): void {
        $data = serialize($this->data);
        $signature = hash("sha256", $data);

        if (strcmp($signature, $this->signature ?? "") !== 0) {
            if (!$this->stream->isWritable() && !$this->stream->isMovable()) {
                throw new DatasetException("Cannot write to a non-writable and non-seekable stream");
            }
        
            $this->signature = $signature;
            $this->stream->clear();

            if (!$this->stream->write($data)) {
                throw new DatasetException("Failed to write session data to file");
            }
        }
    }    
}


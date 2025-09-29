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

/**
 * A volatile, in-memory implementation of {@see SessionRegistry}.
 *
 * This registry stores session data in a simple array that only
 * persists for the duration of the current request. Once the request
 * ends, all data is lost. This is useful for testing or cases where
 * persistence is not required.
 *
 * Each instance of this registry has a unique session identifier
 * (generated if not provided). The identifier can be retrieved via
 * {@see VolatileSessionRegistry::getId()}.
 */
class VolatileSessionRegistry extends BaseSessionRegistry {

    /**
     * @ignore
     *
     * @var string
     */
    protected string $id;

    /**
     * Create a new volatile session.
     *
     * If no ID is provided, one will be generated automatically.
     *
     * @param string|null $sessid   Optional session identifier.
     */
    public function __construct(string|null $sessid = null) {
        $this->id = $sessid ?: $this->generateId();
    }
    
    /**
     * Generate a secure random session ID.
     *
     * IDs are base64-encoded, URL-safe, and trimmed of padding.
     *
     * @param int<1,max> $length    Number of random bytes before encoding.
     *                              Defaults to 16 (128-bit).
     *
     * @return string               The generated session ID.
     */
    public function generateId(int $length = 16): string {
        return rtrim(strtr(base64_encode(random_bytes($length)), "+/", "-_"), "=");
    }
    
    /**
     * Get the current session identifier.
     *
     * @return string
     */
    public function getId(): string {
        return $this->id;
    }

    /**
     * {@inheritdoc}
     *
     * @override {SessionRegistry::save()}
     */
    public function save(): void {}
}


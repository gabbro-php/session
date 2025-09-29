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
 * Abstract base implementation of {@see SessionRegistry}.
 *
 * This class provides a common in-memory store for session key/value pairs
 * and implements the basic operations.
 *
 * Subclasses are responsible for implementing persistence via {@see SessionRegistry::save()},
 *
 * By centralizing the common data handling, this class reduces duplication
 * and ensures consistent behavior across all session implementations.
 */
abstract class BaseSessionRegistry implements SessionRegistry {

    /**
     * @ignore
     *
     * @var array<string,mixed|null>
     */
    protected array $data = [];

    /**
     * {@inheritdoc}
     *
     * @override {SessionRegistry::get()}
     */
    public function get(string $key, mixed $default = null): mixed {
        return $this->data[$key] ?? $default;
    }

    /**
     * {@inheritdoc}
     *
     * @override {SessionRegistry::set()}
     */
    public function set(string $key, mixed $value): void {
        $this->data[$key] = $value;
    }

    /**
     * {@inheritdoc}
     *
     * @override {SessionRegistry::isSet()}
     */
    public function isSet(string $key): bool {
        return isset($this->data[$key]);
    }

    /**
     * {@inheritdoc}
     *
     * @override {SessionRegistry::unset()}
     */
    public function unset(string $key): void {
        if (isset($this->data[$key])) {
            unset($this->data[$key]);
        }
    }

    /**
     * {@inheritdoc}
     *
     * @override {SessionRegistry::clear()}
     */
    public function clear(): void {
        $this->data = [];
    }
}


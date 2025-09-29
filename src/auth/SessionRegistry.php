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

/**
 * Defines a generic session registry.
 *
 * This interface abstracts session handling, similar in purpose to PHP's
 * built-in `$_SESSION`, but designed to be implementation-agnostic.  
 * 
 * A session registry acts as a key-value store that persists across requests. 
 * Implementations may choose any underlying storage (e.g., in-memory, database, 
 * file system, distributed cache) without exposing those details to the consumer.  
 */
interface SessionRegistry {

    /**
     * Get a value from the session.
     *
     * If the key does not exist, the provided default value is returned instead.
     *
     * @template T
     * @param string $key                             The session key to retrieve.
     * @param T|null $default                         A default value to return if the key is not found.
     *
     * @return ($default is null ? T|null : T)        The stored value, or the default if not present.
     */
    function get(string $key, mixed $default = null): mixed;

    /**
     * Store a value in the session.
     *
     * @param string $key             The session key.
     * @param mixed|null $value       The value to associate with the key.  
     *                                A `null` value may still be explicitly stored.
     *
     * @return void
     */
    function set(string $key, mixed $value): void;

    /**
     * Check whether a key is set in the session.
     *
     * @param string $key             The session key to check.
     *
     * @return bool                   Returns `true` if the key exists, `false` otherwise.
     */
    function isSet(string $key): bool;

    /**
     * Remove a key and its value from the session.
     *
     * @param string $key             The session key to remove.
     *
     * @return void
     */
    function unset(string $key): void;

    /**
     * Clear all values in the current session.
     *
     * After this call, the session will be empty but still active.
     *
     * @return void
     */
    function clear(): void;

    /**
     * Save the current session state to the underlying storage.
     *
     * Some implementations may use a write-back strategy where values are cached
     * in memory and only written back to persistent storage at save-time.
     *
     * This method ensures that changes are persisted and should normally be
     * called once per request lifecycle (e.g., at shutdown).
     *
     * @note                            Depending on the storage being used, this may involve I/O overhead.
     *
     * @throws DatasetException         If the session cannot be saved.
     *
     * @return void
     */
    function save(): void;
}


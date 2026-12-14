<?php

namespace Illuminate\Encryption;

echo "<pre>";

var_dump(function_exists('openssl_cipher_iv_length'));

var_dump(function_exists(__NAMESPACE__ . '\\openssl_cipher_iv_length'));

var_dump(openssl_cipher_iv_length('AES-256-CBC'));

echo "</pre>";
<?php

declare(strict_types=1);

/*
 * Konfigurasi database.
 *
 * Lokal Laragon/XAMPP biasanya:
 * DB_HOST = 'localhost', DB_USER = 'root', DB_PASS = ''
 *
 * Hostinger shared hosting:
 * - Buat database dan user dari hPanel terlebih dahulu.
 * - Isi DB_NAME dan DB_USER memakai nama lengkap yang diberi Hostinger,
 *   biasanya memakai prefix seperti u123456789_spk_laptop.
 * - Isi DB_PASS dengan password user database dari hPanel.
 * - DB_HOST biasanya 'localhost', tetapi cek detail "MySQL Host" di hPanel.
 */
const DB_HOST = 'localhost';
const DB_PORT = '3306';
const DB_NAME = 'spk_laptop';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

function getServerConnection(): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=' . DB_CHARSET;

    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function getConnection(): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

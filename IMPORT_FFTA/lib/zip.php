<?php
/**
 * Minimal reader of ZIP archives held in memory: no PHP extension needed, no file ever written.
 *
 * Every length and offset in this file is a number of bytes: the archive is binary.
 */

/** Largest entry unpacked, in bytes: the biggest table of a real backup is of 100 kB. */
const IFA_ZIP_MAX = 8000000;

/** Most entries of an archive: a real backup has 42. */
const IFA_ZIP_FILES = 2000;

/**
 * Files of an archive.
 *
 * @param string $zip Content of the archive.
 * @return array|null Path (slashes, lower case) => [offset, packed size, size, method, date Y-m-d H:i, CRC]. null when it is not a ZIP.
 */
function ifa_zip_list($zip) {
    $n = strlen($zip); // bytes
    $end = strrpos(substr($zip, max(0, $n - 66000)), "PK\x05\x06"); // bytes
    if ($end === false) return null;
    $end += max(0, $n - 66000);
    if ($end + 22 > $n) return null;
    $h = unpack('vcount/Vsize/Voffset', substr($zip, $end + 10, 10)); // bytes
    if ($h['count'] > IFA_ZIP_FILES) return null;
    $out = [];
    $p = $h['offset'];
    for ($i = 0; $i < $h['count']; $i++) {
        if ($p + 46 > $n || substr($zip, $p, 4) !== "PK\x01\x02") return null; // bytes
        $e = unpack('vflags/vmethod/vtime/vdate/Vcrc/Vpacked/Vsize/vname/vextra/vcomment', substr($zip, $p + 8, 26)); // bytes
        $at = unpack('Vat', substr($zip, $p + 42, 4))['at']; // bytes
        $name = strtolower(str_replace('\\', '/', substr($zip, $p + 46, $e['name']))); // bytes: only ASCII names are used
        if (!($e['flags'] & 1)) {
            $out[$name] = [$at, $e['packed'], $e['size'], $e['method'], sprintf('%04d-%02d-%02d %02d:%02d', 1980 + ($e['date'] >> 9), $e['date'] >> 5 & 15,
                $e['date'] & 31, $e['time'] >> 11, $e['time'] >> 5 & 63), $e['crc']];
        }
        $p += 46 + $e['name'] + $e['extra'] + $e['comment'];
    }
    return $out;
}

/**
 * Content of one file of an archive, null when it is damaged: its size and its checksum are compared.
 *
 * @param string $zip
 * @param array $e Entry given by ifa_zip_list().
 * @return string|null
 */
function ifa_zip_get($zip, $e) {
    list($at, $packed, $size, $method, , $crc) = $e;
    if ($size > IFA_ZIP_MAX || $at + 30 > strlen($zip) || substr($zip, $at, 4) !== "PK\x03\x04") return null; // bytes
    $h = unpack('vname/vextra', substr($zip, $at + 26, 4)); // bytes
    $data = substr($zip, $at + 30 + $h['name'] + $h['extra'], $packed); // bytes
    if ($method === 8) $data = @gzinflate($data, IFA_ZIP_MAX);
    elseif ($method !== 0) return null;
    return $data !== false && strlen($data) === $size && crc32($data) === $crc ? $data : null; // bytes
}

<?php
defined( 'ABSPATH' ) || exit;

/**
 * Remote storage adapters for WBSJ ACC backup archives.
 *
 * Supports S3-compatible object storage (AWS Signature V4) and SFTP
 * (PHP ssh2 extension with mandatory SHA-256 host-key pinning).
 */
final class WBSJ_ACC_Remote_Storage {
    const S3_SINGLE_PUT_LIMIT = 33554432; // 32 MiB.
    const S3_PART_SIZE = 8388608; // 8 MiB.

    public static function key_for_filename( $config, $filename ) {
        $filename = basename( sanitize_file_name( $filename ) );
        if ( 'sftp' === ( $config['remote_provider'] ?? '' ) ) {
            $dir = self::normalize_remote_directory( $config['sftp_remote_dir'] ?? '' );
            return trailingslashit( $dir ) . $filename;
        }
        $prefix = trim( (string) ( $config['s3_prefix'] ?? '' ), '/' );
        return ( '' !== $prefix ? $prefix . '/' : '' ) . $filename;
    }

    public static function upload_file( $local_path, $remote_key, $config ) {
        if ( ! is_file( $local_path ) || ! is_readable( $local_path ) ) {
            return new WP_Error( 'remote_local_file_missing', 'فایل پشتیبان محلی برای ارسال پیدا نشد.' );
        }
        if ( 's3' === ( $config['remote_provider'] ?? '' ) ) {
            return self::s3_upload( $local_path, $remote_key, $config );
        }
        if ( 'sftp' === ( $config['remote_provider'] ?? '' ) ) {
            return self::sftp_upload( $local_path, $remote_key, $config );
        }
        return new WP_Error( 'remote_provider_invalid', 'نوع فضای ذخیره‌سازی خارجی انتخاب نشده است.' );
    }

    public static function download_file( $remote_key, $destination, $config ) {
        if ( 's3' === ( $config['remote_provider'] ?? '' ) ) {
            return self::s3_download( $remote_key, $destination, $config );
        }
        if ( 'sftp' === ( $config['remote_provider'] ?? '' ) ) {
            return self::sftp_download( $remote_key, $destination, $config );
        }
        return new WP_Error( 'remote_provider_invalid', 'نوع فضای ذخیره‌سازی خارجی انتخاب نشده است.' );
    }

    public static function delete_file( $remote_key, $config ) {
        if ( 's3' === ( $config['remote_provider'] ?? '' ) ) {
            return self::s3_delete( $remote_key, $config );
        }
        if ( 'sftp' === ( $config['remote_provider'] ?? '' ) ) {
            return self::sftp_delete( $remote_key, $config );
        }
        return new WP_Error( 'remote_provider_invalid', 'نوع فضای ذخیره‌سازی خارجی انتخاب نشده است.' );
    }

    public static function test_connection( $config ) {
        if ( 's3' === ( $config['remote_provider'] ?? '' ) ) {
            $key = self::key_for_filename( $config, '.wbsj-acc-test-' . wp_generate_password( 12, false, false ) . '.txt' );
            $temp = tempnam( sys_get_temp_dir(), 'wbsjacc-remote-test-' );
            if ( ! $temp ) {
                return new WP_Error( 'remote_test_temp_failed', 'فایل آزمایشی اتصال ایجاد نشد.' );
            }
            file_put_contents( $temp, 'WBSJ ACC remote storage connectivity test' );
            $uploaded = self::s3_upload( $temp, $key, $config );
            @unlink( $temp );
            if ( is_wp_error( $uploaded ) ) {
                return $uploaded;
            }
            $deleted = self::s3_delete( $key, $config );
            if ( is_wp_error( $deleted ) ) {
                return new WP_Error( 'remote_test_cleanup_failed', 'ارسال آزمایشی موفق بود، اما حذف فایل آزمایشی انجام نشد. دسترسی Delete را بررسی کنید.' );
            }
            return true;
        }

        if ( 'sftp' === ( $config['remote_provider'] ?? '' ) ) {
            $connection = self::sftp_connect( $config );
            if ( is_wp_error( $connection ) ) {
                return $connection;
            }
            $remote_dir = self::normalize_remote_directory( $config['sftp_remote_dir'] ?? '' );
            $mkdir = self::sftp_ensure_directory( $connection['sftp'], $remote_dir );
            if ( is_wp_error( $mkdir ) ) {
                self::sftp_close( $connection );
                return $mkdir;
            }
            $test_path = trailingslashit( $remote_dir ) . '.wbsj-acc-test-' . wp_generate_password( 12, false, false ) . '.txt';
            $test = tempnam( sys_get_temp_dir(), 'wbsjacc-sftp-test-' );
            if ( ! $test ) {
                self::sftp_close( $connection );
                return new WP_Error( 'sftp_test_temp_failed', 'فایل آزمایشی SFTP ایجاد نشد.' );
            }
            file_put_contents( $test, 'WBSJ ACC SFTP connectivity test' );
            $uploaded = self::sftp_write_path( $connection['sftp'], $test, $test_path );
            @unlink( $test );
            $deleted = $uploaded ? @ssh2_sftp_unlink( $connection['sftp'], $test_path ) : false;
            self::sftp_close( $connection );
            if ( ! $uploaded || ! $deleted ) {
                return new WP_Error( 'sftp_test_failed', 'اتصال برقرار شد، اما نوشتن یا حذف فایل آزمایشی در مسیر مقصد ناموفق بود.' );
            }
            return true;
        }
        return new WP_Error( 'remote_provider_invalid', 'ابتدا نوع فضای ذخیره‌سازی خارجی را انتخاب کنید.' );
    }

    private static function s3_allowed_key( $key, $config ) {
        $key = (string) $key;
        if ( '' === $key || strlen( $key ) > 500 || false !== strpos( $key, "\0" ) || '/' === substr( $key, 0, 1 ) ) {
            return '';
        }
        foreach ( explode( '/', $key ) as $segment ) {
            if ( '' === $segment || '.' === $segment || '..' === $segment ) {
                return '';
            }
        }
        $prefix = trim( (string) ( $config['s3_prefix'] ?? '' ), '/' );
        if ( '' !== $prefix && 0 !== strpos( $key, $prefix . '/' ) ) {
            return '';
        }
        return $key;
    }

    private static function s3_validate( $config ) {
        $endpoint = trim( (string) ( $config['s3_endpoint'] ?? '' ) );
        $region = trim( (string) ( $config['s3_region'] ?? '' ) );
        $bucket = trim( (string) ( $config['s3_bucket'] ?? '' ) );
        $access = trim( (string) ( $config['s3_access_key'] ?? '' ) );
        $secret = (string) ( $config['s3_secret_key'] ?? '' );
        $parts = $endpoint ? parse_url( $endpoint ) : false;
        if ( ! $parts || empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'https', 'http' ), true ) || ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) || ! empty( $parts['query'] ) || ! empty( $parts['fragment'] ) ) {
            return new WP_Error( 's3_endpoint_invalid', 'نشانی Endpoint فضای S3 معتبر نیست؛ از نشانی کامل https:// استفاده کنید.' );
        }
        if ( 'http' === strtolower( $parts['scheme'] ) && ! in_array( strtolower( $parts['host'] ), array( 'localhost', '127.0.0.1' ), true ) ) {
            return new WP_Error( 's3_endpoint_insecure', 'برای اتصال S3 استفاده از HTTPS الزامی است؛ HTTP فقط برای localhost مجاز است.' );
        }
        $endpoint_path = trim( (string) ( $parts['path'] ?? '' ), '/' );
        if ( strlen( $endpoint_path ) > 255 || preg_match( '/[^A-Za-z0-9._~\\/-]/', $endpoint_path ) || in_array( '.', explode( '/', $endpoint_path ), true ) || in_array( '..', explode( '/', $endpoint_path ), true ) ) {
            return new WP_Error( 's3_endpoint_path_invalid', 'مسیر پایه Endpoint باید فقط شامل حروف، اعداد، خط تیره و اسلش باشد.' );
        }
        if ( ! preg_match( '/^(?!.*\\.\\.)(?!.*\\.-)(?!.*-\\.)(?![0-9]+(?:\\.[0-9]+){3}$)[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]$/', $bucket ) ) {
            return new WP_Error( 's3_bucket_invalid', 'نام Bucket معتبر نیست.' );
        }
        if ( ! preg_match( '/^[a-z0-9-]{1,64}$/', $region ) ) {
            return new WP_Error( 's3_region_invalid', 'Region فضای S3 معتبر نیست.' );
        }
        if ( '' === $access || '' === $secret ) {
            return new WP_Error( 's3_credentials_missing', 'Access Key و Secret Key فضای S3 باید تنظیم شوند.' );
        }
        return $parts;
    }

    private static function s3_canonical_uri( $path ) {
        $segments = explode( '/', ltrim( (string) $path, '/' ) );
        $encoded = array();
        foreach ( $segments as $segment ) {
            $encoded[] = rawurlencode( $segment );
        }
        return '/' . implode( '/', $encoded );
    }

    private static function s3_canonical_query( $query ) {
        $pairs = array();
        foreach ( (array) $query as $key => $value ) {
            $pairs[] = rawurlencode( (string) $key ) . '=' . rawurlencode( (string) $value );
        }
        sort( $pairs, SORT_STRING );
        return implode( '&', $pairs );
    }

    private static function s3_request( $method, $key, $query, $body, $config, $stream_to_file = '' ) {
        $endpoint = self::s3_validate( $config );
        if ( is_wp_error( $endpoint ) ) {
            return $endpoint;
        }
        $scheme = strtolower( $endpoint['scheme'] );
        $base_host = strtolower( $endpoint['host'] );
        $port = isset( $endpoint['port'] ) ? absint( $endpoint['port'] ) : 0;
        $host = $base_host;
        if ( $port && ! ( ( 'https' === $scheme && 443 === $port ) || ( 'http' === $scheme && 80 === $port ) ) ) {
            $host .= ':' . $port;
        }
        $base_path = trim( (string) ( $endpoint['path'] ?? '' ), '/' );
        $bucket = (string) $config['s3_bucket'];
        if ( ! empty( $config['s3_path_style'] ) ) {
            $path = ( $base_path ? $base_path . '/' : '' ) . $bucket . '/' . ltrim( (string) $key, '/' );
        } else {
            $host = $bucket . '.' . $host;
            $path = ( $base_path ? $base_path . '/' : '' ) . ltrim( (string) $key, '/' );
        }
        $uri = self::s3_canonical_uri( $path );
        $canonical_query = self::s3_canonical_query( $query );
        $url = $scheme . '://' . $host . $uri . ( '' !== $canonical_query ? '?' . $canonical_query : '' );

        $method = strtoupper( $method );
        $payload = null === $body ? '' : (string) $body;
        $payload_hash = hash( 'sha256', $payload );
        $amz_date = gmdate( 'Ymd\THis\Z' );
        $date = gmdate( 'Ymd' );
        $headers = array(
            'host' => $host,
            'x-amz-content-sha256' => $payload_hash,
            'x-amz-date' => $amz_date,
        );
        $content_type = '';
        if ( null !== $body && '' !== $body ) {
            $content_type = ( 'POST' === $method && false !== strpos( $payload, '<CompleteMultipartUpload>' ) ) ? 'application/xml' : 'application/octet-stream';
            $headers['content-type'] = $content_type;
        }
        $canonical_headers = '';
        $header_names = array_keys( $headers );
        sort( $header_names, SORT_STRING );
        foreach ( $header_names as $header_name ) {
            $canonical_headers .= $header_name . ':' . trim( preg_replace( '/\s+/', ' ', $headers[ $header_name ] ) ) . "\n";
        }
        $signed_headers = implode( ';', $header_names );
        $canonical_request = $method . "\n" . $uri . "\n" . $canonical_query . "\n" . $canonical_headers . "\n" . $signed_headers . "\n" . $payload_hash;
        $scope = $date . '/' . $config['s3_region'] . '/s3/aws4_request';
        $string_to_sign = "AWS4-HMAC-SHA256\n" . $amz_date . "\n" . $scope . "\n" . hash( 'sha256', $canonical_request );
        $date_key = hash_hmac( 'sha256', $date, 'AWS4' . $config['s3_secret_key'], true );
        $region_key = hash_hmac( 'sha256', $config['s3_region'], $date_key, true );
        $service_key = hash_hmac( 'sha256', 's3', $region_key, true );
        $signing_key = hash_hmac( 'sha256', 'aws4_request', $service_key, true );
        $signature = hash_hmac( 'sha256', $string_to_sign, $signing_key );
        $authorization = 'AWS4-HMAC-SHA256 Credential=' . $config['s3_access_key'] . '/' . $scope . ', SignedHeaders=' . $signed_headers . ', Signature=' . $signature;

        $request_headers = array(
            'Host' => $host,
            'x-amz-date' => $amz_date,
            'x-amz-content-sha256' => $payload_hash,
            'Authorization' => $authorization,
        );
        if ( $content_type ) {
            $request_headers['Content-Type'] = $content_type;
        }
        $args = array(
            'method' => $method,
            'headers' => $request_headers,
            'timeout' => 180,
            'redirection' => 0,
            'sslverify' => true,
            'reject_unsafe_urls' => true,
        );
        if ( null !== $body ) {
            $args['body'] = $payload;
        }
        if ( $stream_to_file ) {
            $args['stream'] = true;
            $args['filename'] = $stream_to_file;
        }
        $response = wp_remote_request( $url, $args );
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 's3_http_error', 'ارتباط با فضای S3 ناموفق بود: ' . sanitize_text_field( $response->get_error_message() ) );
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );
        if ( $code < 200 || $code >= 300 ) {
            $remote_message = '';
            if ( is_string( $response_body ) && preg_match( '/<Message>(.*?)<\/Message>/s', $response_body, $match ) ) {
                $remote_message = sanitize_text_field( html_entity_decode( strip_tags( $match[1] ), ENT_QUOTES, 'UTF-8' ) );
            }
            $message = 'فضای S3 پاسخ موفق نداد (HTTP ' . $code . ').';
            if ( $remote_message ) {
                $message .= ' ' . $remote_message;
            }
            return new WP_Error( 's3_http_status', $message );
        }
        return array(
            'code' => $code,
            'body' => (string) $response_body,
            'etag' => (string) wp_remote_retrieve_header( $response, 'etag' ),
            'headers' => isset( $response['headers'] ) ? $response['headers'] : array(),
        );
    }

    private static function s3_upload( $local_path, $key, $config ) {
        $key = self::s3_allowed_key( $key, $config );
        if ( '' === $key ) {
            return new WP_Error( 's3_object_key_invalid', 'مسیر شیء در Bucket خارج از Prefix مجاز یا نامعتبر است.' );
        }
        $size = (int) filesize( $local_path );
        if ( $size > 5497558138880 ) {
            return new WP_Error( 's3_object_too_large', 'حجم فایل از سقف ۵ ترابایتی S3 بیشتر است.' );
        }
        if ( $size <= self::S3_SINGLE_PUT_LIMIT ) {
            $body = file_get_contents( $local_path );
            if ( false === $body ) {
                return new WP_Error( 's3_file_read_failed', 'خواندن فایل برای ارسال به S3 ناموفق بود.' );
            }
            $result = self::s3_request( 'PUT', $key, array(), $body, $config );
            return is_wp_error( $result ) ? $result : true;
        }

        $init = self::s3_request( 'POST', $key, array( 'uploads' => '' ), '', $config );
        if ( is_wp_error( $init ) ) {
            return $init;
        }
        if ( ! preg_match( '/<UploadId>(.*?)<\/UploadId>/s', $init['body'], $match ) ) {
            return new WP_Error( 's3_multipart_init_failed', 'فضای S3 شناسه بارگذاری چندبخشی را برنگرداند.' );
        }
        $upload_id = html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' );
        $part_size = max( self::S3_PART_SIZE, (int) ceil( $size / 10000 ) );
        $part_size = (int) ( ceil( $part_size / 1048576 ) * 1048576 );
        if ( $part_size > 5368709120 ) {
            self::s3_request( 'DELETE', $key, array( 'uploadId' => $upload_id ), null, $config );
            return new WP_Error( 's3_multipart_object_too_large', 'حجم فایل از سقف قابل پشتیبانی بارگذاری چندبخشی S3 بیشتر است.' );
        }
        $handle = fopen( $local_path, 'rb' );
        if ( ! $handle ) {
            self::s3_request( 'DELETE', $key, array( 'uploadId' => $upload_id ), null, $config );
            return new WP_Error( 's3_file_read_failed', 'فایل محلی برای بارگذاری چندبخشی باز نشد.' );
        }
        $parts = array();
        $part_number = 1;
        $failed = null;
        while ( ! feof( $handle ) ) {
            $chunk = fread( $handle, $part_size );
            if ( false === $chunk ) {
                $failed = new WP_Error( 's3_part_read_failed', 'خواندن یکی از بخش‌های فایل پشتیبان ناموفق بود.' );
                break;
            }
            if ( '' === $chunk ) {
                break;
            }
            $uploaded = self::s3_request( 'PUT', $key, array( 'partNumber' => (string) $part_number, 'uploadId' => $upload_id ), $chunk, $config );
            if ( is_wp_error( $uploaded ) || '' === $uploaded['etag'] ) {
                $failed = is_wp_error( $uploaded ) ? $uploaded : new WP_Error( 's3_part_etag_missing', 'فضای S3 برای یکی از بخش‌ها ETag برنگرداند.' );
                break;
            }
            $parts[] = array( 'number' => $part_number, 'etag' => $uploaded['etag'] );
            $part_number++;
        }
        fclose( $handle );
        if ( is_wp_error( $failed ) ) {
            self::s3_request( 'DELETE', $key, array( 'uploadId' => $upload_id ), null, $config );
            return $failed;
        }
        $xml = '<CompleteMultipartUpload>';
        foreach ( $parts as $part ) {
            $xml .= '<Part><PartNumber>' . absint( $part['number'] ) . '</PartNumber><ETag>' . htmlspecialchars( $part['etag'], ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</ETag></Part>';
        }
        $xml .= '</CompleteMultipartUpload>';
        $complete = self::s3_request( 'POST', $key, array( 'uploadId' => $upload_id ), $xml, $config );
        if ( ! is_wp_error( $complete ) && preg_match( '/<Error(?:\\s|>)/', $complete['body'] ) ) {
            $complete = new WP_Error( 's3_multipart_complete_error', 'سرویس S3 هنگام تکمیل بارگذاری چندبخشی خطا برگرداند.' );
        }
        if ( is_wp_error( $complete ) ) {
            self::s3_request( 'DELETE', $key, array( 'uploadId' => $upload_id ), null, $config );
            return $complete;
        }
        return true;
    }

    private static function s3_download( $key, $destination, $config ) {
        $key = self::s3_allowed_key( $key, $config );
        if ( '' === $key ) {
            return new WP_Error( 's3_object_key_invalid', 'مسیر شیء خارجی در Bucket نامعتبر است.' );
        }
        if ( file_exists( $destination ) && ! is_writable( $destination ) ) {
            return new WP_Error( 's3_destination_not_writable', 'مسیر موقت دریافت فایل قابل نوشتن نیست.' );
        }
        $result = self::s3_request( 'GET', $key, array(), null, $config, $destination );
        if ( is_wp_error( $result ) ) {
            @unlink( $destination );
            return $result;
        }
        if ( ! is_file( $destination ) || ! is_readable( $destination ) ) {
            return new WP_Error( 's3_download_incomplete', 'فضای S3 پاسخ داد اما فایل روی سرور ذخیره نشد.' );
        }
        @chmod( $destination, 0600 );
        return true;
    }

    private static function s3_delete( $key, $config ) {
        $key = self::s3_allowed_key( $key, $config );
        if ( '' === $key ) {
            return new WP_Error( 's3_object_key_invalid', 'مسیر شیء خارجی در Bucket نامعتبر است.' );
        }
        $result = self::s3_request( 'DELETE', $key, array(), null, $config );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        return true;
    }

    private static function normalize_remote_directory( $path ) {
        $path = trim( str_replace( '\\', '/', (string) $path ) );
        if ( '' === $path || '/' !== substr( $path, 0, 1 ) || false !== strpos( $path, "\0" ) ) {
            return '';
        }
        $parts = explode( '/', $path );
        $safe = array();
        foreach ( $parts as $part ) {
            if ( '' === $part || '.' === $part ) {
                continue;
            }
            if ( '..' === $part || ! preg_match( '/^[A-Za-z0-9._-]+$/', $part ) ) {
                return '';
            }
            $safe[] = $part;
        }
        return empty( $safe ) ? '' : '/' . implode( '/', $safe );
    }

    private static function normalize_sftp_file_path( $path ) {
        $path = str_replace( '\\', '/', (string) $path );
        if ( false !== strpos( $path, "\0" ) || '/' !== substr( $path, 0, 1 ) ) {
            return '';
        }
        $directory = self::normalize_remote_directory( dirname( $path ) );
        $filename = basename( $path );
        if ( '' === $directory || ! preg_match( '/^[A-Za-z0-9._-]{1,190}$/', $filename ) || '.' === $filename || '..' === $filename ) {
            return '';
        }
        return trailingslashit( $directory ) . $filename;
    }

    private static function sftp_allowed_file_path( $path, $config ) {
        $path = self::normalize_sftp_file_path( $path );
        $base = self::normalize_remote_directory( $config['sftp_remote_dir'] ?? '' );
        if ( '' === $path || '' === $base || 0 !== strpos( $path, trailingslashit( $base ) ) ) {
            return '';
        }
        return $path;
    }

    private static function sftp_connect( $config ) {
        $required_functions = array( 'ssh2_connect', 'ssh2_sftp', 'ssh2_fingerprint', 'ssh2_auth_password', 'ssh2_sftp_mkdir', 'ssh2_sftp_stat', 'ssh2_sftp_unlink' );
        foreach ( $required_functions as $required_function ) {
            if ( ! function_exists( $required_function ) ) {
                return new WP_Error( 'sftp_extension_missing', 'افزونه PHP SSH2 با توابع موردنیاز SFTP باید روی سرور فعال باشد.' );
            }
        }
        $host = trim( (string) ( $config['sftp_host'] ?? '' ) );
        $port = absint( $config['sftp_port'] ?? 22 );
        $username = trim( (string) ( $config['sftp_username'] ?? '' ) );
        $fingerprint_input = trim( (string) ( $config['sftp_fingerprint'] ?? '' ) );
        $fingerprint_hex = strtolower( preg_replace( '/[^a-f0-9]/i', '', $fingerprint_input ) );
        $fingerprint_base64 = preg_replace( '/^SHA256:/i', '', $fingerprint_input );
        $fingerprint_is_hex = 64 === strlen( $fingerprint_hex ) && preg_match( '/^[a-f0-9]{64}$/', $fingerprint_hex );
        $fingerprint_is_base64 = preg_match( '/^[A-Za-z0-9+\/=]{42,48}$/', $fingerprint_base64 );
        if ( ! preg_match( '/^[A-Za-z0-9.-]{1,253}$/', $host ) || $port < 1 || $port > 65535 || '' === $username || ( ! $fingerprint_is_hex && ! $fingerprint_is_base64 ) ) {
            return new WP_Error( 'sftp_config_invalid', 'Host، Port، Username و SHA-256 Fingerprint معتبر برای SFTP الزامی است.' );
        }
        $connection = @ssh2_connect( $host, $port );
        if ( ! $connection ) {
            return new WP_Error( 'sftp_connect_failed', 'اتصال SSH به سرور مقصد برقرار نشد.' );
        }
        $sha256_flag = defined( 'SSH2_FINGERPRINT_SHA256' ) ? SSH2_FINGERPRINT_SHA256 : 2;
        $hex_flag = defined( 'SSH2_FINGERPRINT_HEX' ) ? SSH2_FINGERPRINT_HEX : 0;
        $actual_hex = strtolower( preg_replace( '/[^a-f0-9]/i', '', (string) @ssh2_fingerprint( $connection, $sha256_flag | $hex_flag ) ) );
        $fingerprint_matches = $fingerprint_is_hex && '' !== $actual_hex && hash_equals( $fingerprint_hex, $actual_hex );
        if ( ! $fingerprint_matches && $fingerprint_is_base64 ) {
            $raw_flag = defined( 'SSH2_FINGERPRINT_RAW' ) ? SSH2_FINGERPRINT_RAW : 0;
            $actual_raw = @ssh2_fingerprint( $connection, $sha256_flag | $raw_flag );
            if ( is_string( $actual_raw ) && '' !== $actual_raw ) {
                $actual_base64 = rtrim( base64_encode( $actual_raw ), '=' );
                $expected_base64 = rtrim( $fingerprint_base64, '=' );
                $fingerprint_matches = hash_equals( $expected_base64, $actual_base64 );
            }
        }
        if ( ! $fingerprint_matches ) {
            if ( function_exists( 'ssh2_disconnect' ) ) {
                @ssh2_disconnect( $connection );
            }
            return new WP_Error( 'sftp_host_key_mismatch', 'Fingerprint کلید میزبان SFTP با مقدار ثبت‌شده مطابقت ندارد؛ اتصال رد شد.' );
        }

        $authenticated = false;
        if ( 'password' === ( $config['sftp_auth_method'] ?? 'password' ) ) {
            $authenticated = ! empty( $config['sftp_password'] ) && @ssh2_auth_password( $connection, $username, $config['sftp_password'] );
        } elseif ( 'key' === ( $config['sftp_auth_method'] ?? '' ) ) {
            if ( ! function_exists( 'ssh2_auth_pubkey_file' ) ) {
                if ( function_exists( 'ssh2_disconnect' ) ) {
                    @ssh2_disconnect( $connection );
                }
                return new WP_Error( 'sftp_key_auth_unavailable', 'روش احراز هویت با کلید SSH در نسخه نصب‌شده PHP SSH2 در دسترس نیست.' );
            }
            if ( empty( $config['sftp_public_key'] ) || empty( $config['sftp_private_key'] ) ) {
                if ( function_exists( 'ssh2_disconnect' ) ) {
                @ssh2_disconnect( $connection );
            }
            return new WP_Error( 'sftp_key_missing', 'کلید عمومی و خصوصی برای احراز هویت SFTP لازم است.' );
            }
            $public_file = tempnam( sys_get_temp_dir(), 'wbsjacc-pub-' );
            $private_file = tempnam( sys_get_temp_dir(), 'wbsjacc-key-' );
            if ( ! $public_file || ! $private_file ) {
                if ( $public_file ) { @unlink( $public_file ); }
                if ( $private_file ) { @unlink( $private_file ); }
                if ( function_exists( 'ssh2_disconnect' ) ) {
                    @ssh2_disconnect( $connection );
                }
                return new WP_Error( 'sftp_key_temp_failed', 'فایل موقت کلید SSH ایجاد نشد.' );
            }
            file_put_contents( $public_file, $config['sftp_public_key'] );
            file_put_contents( $private_file, $config['sftp_private_key'] );
            @chmod( $public_file, 0600 );
            @chmod( $private_file, 0600 );
            $authenticated = @ssh2_auth_pubkey_file( $connection, $username, $public_file, $private_file, (string) ( $config['sftp_key_passphrase'] ?? '' ) );
            @unlink( $public_file );
            @unlink( $private_file );
        }
        if ( ! $authenticated ) {
            if ( function_exists( 'ssh2_disconnect' ) ) {
                @ssh2_disconnect( $connection );
            }
            return new WP_Error( 'sftp_auth_failed', 'احراز هویت SFTP ناموفق بود.' );
        }
        $sftp = @ssh2_sftp( $connection );
        if ( ! $sftp ) {
            if ( function_exists( 'ssh2_disconnect' ) ) {
                @ssh2_disconnect( $connection );
            }
            return new WP_Error( 'sftp_session_failed', 'ایجاد نشست SFTP ناموفق بود.' );
        }
        return array( 'connection' => $connection, 'sftp' => $sftp );
    }

    private static function sftp_close( $connection ) {
        if ( ! empty( $connection['connection'] ) && function_exists( 'ssh2_disconnect' ) ) {
            @ssh2_disconnect( $connection['connection'] );
        }
    }

    private static function sftp_ensure_directory( $sftp, $directory ) {
        if ( '' === $directory ) {
            return new WP_Error( 'sftp_directory_invalid', 'مسیر مقصد SFTP باید یک مسیر مطلق و معتبر باشد.' );
        }
        if ( ! @ssh2_sftp_mkdir( $sftp, $directory, 0700, true ) ) {
            $stat = @ssh2_sftp_stat( $sftp, $directory );
            if ( ! is_array( $stat ) ) {
                return new WP_Error( 'sftp_directory_failed', 'ساخت یا دسترسی به پوشه مقصد SFTP ناموفق بود.' );
            }
        }
        return true;
    }

    private static function sftp_write_path( $sftp, $local_path, $remote_path ) {
        $sftp_id = (int) $sftp;
        $source = @fopen( $local_path, 'rb' );
        $target = @fopen( 'ssh2.sftp://' . $sftp_id . $remote_path, 'wb' );
        if ( ! $source || ! $target ) {
            if ( $source ) { fclose( $source ); }
            if ( $target ) { fclose( $target ); }
            return false;
        }
        $copied = stream_copy_to_stream( $source, $target );
        fclose( $source );
        fclose( $target );
        return false !== $copied && (int) $copied === (int) filesize( $local_path );
    }

    private static function sftp_upload( $local_path, $remote_path, $config ) {
        $remote_path = self::sftp_allowed_file_path( $remote_path, $config );
        if ( '' === $remote_path ) {
            return new WP_Error( 'sftp_remote_path_invalid', 'مسیر فایل مقصد SFTP معتبر نیست.' );
        }
        $connection = self::sftp_connect( $config );
        if ( is_wp_error( $connection ) ) {
            return $connection;
        }
        $directory = dirname( $remote_path );
        $ready = self::sftp_ensure_directory( $connection['sftp'], $directory );
        if ( is_wp_error( $ready ) ) {
            self::sftp_close( $connection );
            return $ready;
        }
        $ok = self::sftp_write_path( $connection['sftp'], $local_path, $remote_path );
        self::sftp_close( $connection );
        return $ok ? true : new WP_Error( 'sftp_upload_failed', 'ارسال فایل به مسیر SFTP کامل نشد.' );
    }

    private static function sftp_download( $remote_path, $destination, $config ) {
        $remote_path = self::sftp_allowed_file_path( $remote_path, $config );
        if ( '' === $remote_path ) {
            return new WP_Error( 'sftp_remote_path_invalid', 'مسیر فایل خارجی SFTP معتبر نیست.' );
        }
        $connection = self::sftp_connect( $config );
        if ( is_wp_error( $connection ) ) {
            return $connection;
        }
        $sftp_id = (int) $connection['sftp'];
        $source = @fopen( 'ssh2.sftp://' . $sftp_id . $remote_path, 'rb' );
        $target = @fopen( $destination, 'wb' );
        if ( ! $source || ! $target ) {
            if ( $source ) { fclose( $source ); }
            if ( $target ) { fclose( $target ); }
            self::sftp_close( $connection );
            @unlink( $destination );
            return new WP_Error( 'sftp_download_open_failed', 'فایل خارجی یا مسیر محلی برای بازیابی قابل باز شدن نیست.' );
        }
        $copied = stream_copy_to_stream( $source, $target );
        fclose( $source );
        fclose( $target );
        self::sftp_close( $connection );
        if ( false === $copied || ! is_file( $destination ) ) {
            @unlink( $destination );
            return new WP_Error( 'sftp_download_failed', 'دریافت فایل از SFTP کامل نشد.' );
        }
        @chmod( $destination, 0600 );
        return true;
    }

    private static function sftp_delete( $remote_path, $config ) {
        $remote_path = self::sftp_allowed_file_path( $remote_path, $config );
        if ( '' === $remote_path ) {
            return new WP_Error( 'sftp_remote_path_invalid', 'مسیر فایل خارجی SFTP معتبر نیست.' );
        }
        $connection = self::sftp_connect( $config );
        if ( is_wp_error( $connection ) ) {
            return $connection;
        }
        $deleted = @ssh2_sftp_unlink( $connection['sftp'], $remote_path );
        if ( ! $deleted ) {
            $stat = @ssh2_sftp_stat( $connection['sftp'], $remote_path );
            $deleted = ! is_array( $stat );
        }
        self::sftp_close( $connection );
        return $deleted ? true : new WP_Error( 'sftp_delete_failed', 'حذف فایل از فضای SFTP ناموفق بود.' );
    }
}

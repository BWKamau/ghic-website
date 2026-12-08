<?php

$wordpress_bootstrap = __DIR__ . DIRECTORY_SEPARATOR . 'wp-load.php';
if ( ! is_file( $wordpress_bootstrap ) ) {
	$wordpress_bootstrap = __DIR__ . DIRECTORY_SEPARATOR . 'wordpress' . DIRECTORY_SEPARATOR . 'wp-load.php';
}
if ( is_file( $wordpress_bootstrap ) ) {
	require_once $wordpress_bootstrap;
}

function ghic_contact_redirect( $status ) {
	$url = '/contact.html';
	if ( function_exists( 'get_page_by_path' ) && function_exists( 'get_permalink' ) ) {
		$contact_page = get_page_by_path( 'contact' );
		if ( $contact_page ) {
			$url = get_permalink( $contact_page );
		}
	}

	if ( function_exists( 'add_query_arg' ) ) {
		$url = add_query_arg( 'contact_status', $status, $url );
	} else {
		$url .= '?contact_status=' . rawurlencode( $status );
	}
	$url .= '#send-enquiry';

	if ( function_exists( 'wp_safe_redirect' ) ) {
		wp_safe_redirect( $url, 303 );
	} else {
		header( 'Location: ' . $url, true, 303 );
	}
	exit;
}

function ghic_contact_rate_limit() {
	$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
	$host      = isset( $_SERVER['SERVER_NAME'] ) ? strtolower( $_SERVER['SERVER_NAME'] ) : '';
	$file_path = rtrim( sys_get_temp_dir(), DIRECTORY_SEPARATOR )
		. DIRECTORY_SEPARATOR
		. 'ghic-contact-'
		. hash( 'sha256', $host . '|' . $remote_ip );
	$file = fopen( $file_path, 'c+' );
	if ( false === $file ) {
		return 'error';
	}

	if ( ! flock( $file, LOCK_EX ) ) {
		fclose( $file );
		return 'error';
	}

	$stored = stream_get_contents( $file );
	$times  = json_decode( is_string( $stored ) ? $stored : '', true );
	if ( is_string( $stored ) && '' !== trim( $stored ) && ! is_array( $times ) ) {
		flock( $file, LOCK_UN );
		fclose( $file );
		return 'error';
	}
	$now    = time();
	$times  = is_array( $times ) ? array_filter( $times, static function ( $timestamp ) use ( $now ) {
		return is_numeric( $timestamp ) && (int) $timestamp > $now - 600;
	} ) : array();

	if ( count( $times ) >= 4 ) {
		flock( $file, LOCK_UN );
		fclose( $file );
		return 'limited';
	}

	$times[] = $now;
	$encoded = function_exists( 'wp_json_encode' ) ? wp_json_encode( array_values( $times ) ) : json_encode( array_values( $times ) );
	rewind( $file );
	$truncated = ftruncate( $file, 0 );
	$written = is_string( $encoded ) ? fwrite( $file, $encoded ) : false;
	$flushed = fflush( $file );
	flock( $file, LOCK_UN );
	fclose( $file );

	return $truncated && is_string( $encoded ) && strlen( $encoded ) === $written && $flushed ? 'ok' : 'error';
}

if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
	header( 'Allow: POST' );
	http_response_code( 405 );
	exit( 'Method not allowed' );
}

$posted = $_POST;
if ( function_exists( 'wp_unslash' ) ) {
	$posted = wp_unslash( $posted );
}

$honeypot = isset( $posted['website'] ) && is_string( $posted['website'] ) ? trim( $posted['website'] ) : '';
if ( '' !== $honeypot ) {
	ghic_contact_redirect( 'invalid' );
}

$clean_text = static function ( $value ) {
	$value = is_string( $value ) ? strip_tags( $value ) : '';
	$value = preg_replace( '/[\r\n\x00-\x1F\x7F]+/', ' ', $value );
	return trim( is_string( $value ) ? $value : '' );
};

$name         = $clean_text( isset( $posted['name'] ) ? $posted['name'] : '' );
$email        = trim( isset( $posted['email'] ) && is_string( $posted['email'] ) ? $posted['email'] : '' );
$organization = $clean_text( isset( $posted['organization'] ) ? $posted['organization'] : '' );
$topic        = isset( $posted['topic'] ) && is_string( $posted['topic'] ) ? $posted['topic'] : '';
$raw_message  = isset( $posted['message'] ) && is_string( $posted['message'] ) ? strip_tags( $posted['message'] ) : '';
$message      = trim( str_replace( array( "\r\n", "\r" ), "\n", $raw_message ) );
$message      = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $message );
$topics       = array(
	'project'     => 'Project information',
	'partnership' => 'Partnerships and research',
	'media'       => 'Media, visits and events',
	'general'     => 'General enquiry',
);

if (
	'' === $name ||
	strlen( $name ) > 480 ||
	! filter_var( $email, FILTER_VALIDATE_EMAIL ) ||
	strlen( $email ) > 254 ||
	strlen( $organization ) > 640 ||
	! isset( $topics[ $topic ] ) ||
	'' === $message ||
	strlen( $message ) > 40000 ||
	empty( $posted['consent'] ) ||
	'yes' !== $posted['consent']
) {
	ghic_contact_redirect( 'invalid' );
}

$recipient = function_exists( 'get_option' ) ? get_option( 'admin_email' ) : '';
$recipient = is_string( $recipient ) ? trim( $recipient ) : '';
if ( ! is_string( $recipient ) || ! filter_var( $recipient, FILTER_VALIDATE_EMAIL ) ) {
	$recipient = getenv( 'GHIC_CONTACT_EMAIL' );
}
if ( ! is_string( $recipient ) || ! filter_var( $recipient, FILTER_VALIDATE_EMAIL ) ) {
	ghic_contact_redirect( 'unavailable' );
}

$rate_status = ghic_contact_rate_limit();
if ( 'limited' === $rate_status ) {
	ghic_contact_redirect( 'rate_limited' );
}
if ( 'ok' !== $rate_status ) {
	ghic_contact_redirect( 'unavailable' );
}

$body = "Name: {$name}\n"
	. "Email: {$email}\n"
	. 'Organisation: ' . ( '' !== $organization ? $organization : 'Not provided' ) . "\n"
	. 'Enquiry type: ' . $topics[ $topic ] . "\n\n"
	. "Message:\n{$message}\n";
$subject = '[GHIC website] ' . $topics[ $topic ];
$headers = array( 'Reply-To: ' . $email );

if ( function_exists( 'wp_mail' ) ) {
	$sent = wp_mail( $recipient, $subject, $body, $headers );
} else {
	$headers[] = 'Content-Type: text/plain; charset=UTF-8';
	$sent = mail( $recipient, $subject, $body, implode( "\r\n", $headers ) );
}

ghic_contact_redirect( $sent ? 'sent' : 'failed' );

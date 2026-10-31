<?php
/** Plain-text customer return email. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
echo wp_strip_all_tags( $email_heading ) . "\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain-text email, never browser HTML.
if ( $intro ) {
	echo html_entity_decode( wp_strip_all_tags( str_replace( array( '</p>', '<br>', '<br />' ), "\n", $intro ) ), ENT_QUOTES, get_bloginfo( 'charset' ) ) . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.
echo $data['return_id'] . "\n" . $outcome . "\n" . $data['status'] . "\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.
foreach ( $data['items'] as $item ) {
	echo $item['quantity'] . ' × ' . $item['name'] . "\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.
echo "\n" . $data['reason'] . "\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.
if ( 'approved' === $kind ) {
	echo $data['return_address'] . "\n" . wp_strip_all_tags( str_replace( array( '</p>', '<br>', '<br />' ), "\n", $data['instructions'] ) ) . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.
if ( 'rejected' === $kind ) {
	echo $data['rejection_reason'] . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.
if ( 'completed' === $kind && ! $data['refund_id'] ) {
	echo $data['resolution'] . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.
if ( in_array( $kind, array( 'refunded', 'completed' ), true ) && $data['refund_id'] ) {
	echo $data['refund_amount'] . ' · ' . $data['refund_mode'] . "\n\n"; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.
echo ( $sent_to_admin ? $data['staff_url'] : $data['return_url'] ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plain text.

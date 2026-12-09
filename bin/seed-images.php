<?php
// Attach original blog art: featured image + one in-post figure per post (idempotent).
$dir = get_theme_file_path( 'assets/blog/' );
$map = array(
	'wordpress-security-headers-guide'  => array( 'headers', 'Diagram: the browser reads your security headers and blocks framing, MIME sniffing and HTTPS downgrades.', 'How headers protect a visit.' ),
	'stop-wordpress-user-enumeration'   => array( 'users', 'Before and after: the users REST endpoint lists admin, then returns 401 once hidden.', 'Hiding usernames from visitors.' ),
	'exposed-wordpress-files-checklist' => array( 'files', 'Three file types that must never be public: config backups, .git and logs or admin tools.', 'What attackers look for first.' ),
);
require_once ABSPATH . 'wp-admin/includes/image.php';
function wps_att( $file, $alt, $parent ) {
	$name = basename( $file );
	$old  = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => '_wps_src', 'meta_value' => $name, 'numberposts' => 1 ) );
	if ( $old ) { return $old[0]->ID; }
	$up = wp_upload_bits( $name, null, file_get_contents( $file ) );
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => $alt, 'post_status' => 'inherit' ), $up['file'], $parent );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( $id, '_wps_src', $name );
	return $id;
}
foreach ( $map as $slug => $m ) {
	$p = get_page_by_path( $slug, OBJECT, 'post' ); if ( ! $p ) { continue; }
	$f = wps_att( $dir . $m[0] . '.webp', wp_strip_all_tags( $p->post_title ), $p->ID );
	set_post_thumbnail( $p->ID, $f );
	$d = wps_att( $dir . $m[0] . '-diagram.webp', $m[1], $p->ID );
	if ( false === strpos( $p->post_content, 'wp-image-' . $d ) ) {
		$fig = '<!-- wp:image {"id":' . $d . ',"sizeSlug":"large"} --><figure class="wp-block-image size-large">' . wp_get_attachment_image( $d, 'large', false, array( 'class' => 'wp-image-' . $d ) ) . '<figcaption class="wp-element-caption">' . esc_html( $m[2] ) . '</figcaption></figure><!-- /wp:image -->';
		$c = preg_replace( '/<h2/', $fig . "\n<h2", $p->post_content, 1 );
		wp_update_post( array( 'ID' => $p->ID, 'post_content' => $c ) );
	}
}
echo "images ok\n";

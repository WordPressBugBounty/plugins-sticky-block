<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function sticky_block_assets() { 
	wp_register_script(
		'sticky_block-editor-js', 
		plugins_url( 'dist/blocks.build.js', dirname( __FILE__ ) ), 
		array( 'wp-blocks', 'wp-i18n', 'wp-element', 'wp-editor' ), 
		'1.12', 
		array( 'in_footer' => true )
	);

	wp_register_style(
		'sticky_block-css', 
		plugins_url( 'dist/blocks.style.build.css', dirname( __FILE__ ) ), 
		array( 'wp-editor' ), 
		'1.12'
	);

	wp_register_style(
		'sticky_block-editor-css', 
		plugins_url( 'dist/blocks.editor.build.css', dirname( __FILE__ ) ), 
		array( 'wp-edit-blocks' ), 
		'1.12'
	);

	wp_localize_script(
		'sticky_block-editor-js',
		'cgbGlobal', 
		[
			'pluginDirPath' => plugin_dir_path( __DIR__ ),
			'pluginDirUrl'  => plugin_dir_url( __DIR__ ),
		]
	);	

	register_block_type(
		'senff/sticky-block', array(			
			'editor_script' => 'sticky_block-editor-js',
			'style'         => 'sticky_block-css',			
			'editor_style'  => 'sticky_block-editor-css',
		)
	);
}

function sticky_block_frontend() {
	wp_register_script(
		'sticky_block-js', 
		plugins_url('dist/sticky-block.min.js', dirname( __FILE__ )), 
		array( 'jquery' ), 
		'1.12',
		true
		);
		wp_enqueue_script('sticky_block-js');
	}

add_action( 'init', 'sticky_block_assets' );
add_action('wp_enqueue_scripts', 'sticky_block_frontend');

/*
 * =========================================================================================
 * Security fix: the Push-up element (data-pushup) may only contain CSS selector characters.
 * Strips everything else (such as "<") before the block is output, so HTML stored in
 * this attribute can never reach the frontend script.
 * ========================================================================================= 
 */
function sticky_block_sanitize_pushup( $value ) {
	return preg_replace( '/[^A-Za-z0-9\s#.\-_>+~:\[\]="\'()*,^$|]/', '', (string) $value );
}

function sticky_block_filter_pushup( $block_content, $block ) {
	if ( empty( $block['blockName'] ) || 'senff/sticky-block' !== $block['blockName'] ) {
		return $block_content;
	}

	if ( false === stripos( $block_content, 'data-pushup' ) ) {
		return $block_content;
	}

	// WordPress 6.2+: use the HTML API to safely read and rewrite the attribute.
	if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
		$tags = new WP_HTML_Tag_Processor( $block_content );
		while ( $tags->next_tag() ) {
			$pushup = $tags->get_attribute( 'data-pushup' );
			if ( is_string( $pushup ) ) {
				$tags->set_attribute( 'data-pushup', sticky_block_sanitize_pushup( $pushup ) );
			}
		}
		return $tags->get_updated_html();
	}

	// Older WordPress versions: rewrite the quoted attribute value.
	return preg_replace_callback(
		'/(\sdata-pushup\s*=\s*)(["\'])(.*?)\2/is',
		function ( $matches ) {
			$value = html_entity_decode( $matches[3], ENT_QUOTES, 'UTF-8' );
			return $matches[1] . '"' . esc_attr( sticky_block_sanitize_pushup( $value ) ) . '"';
		},
		$block_content
	);
}

add_filter( 'render_block', 'sticky_block_filter_pushup', 10, 2 );
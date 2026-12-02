<?php
/**
 * Plugin Name: AI SEO Autofill (Demo)
 * Plugin URI: https://mintuicion.com
 * Description: Demo version of AI SEO Autofill. Fills in, with Google Gemini, the focus keyword, SEO title and meta description of Yoast SEO or Rank Math on posts, pages, products, categories and tags. Limited for portfolio purposes.
 * Version:     0.4.0-demo
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Juan Jiménez-Castellanos-Carmona (Mintuicion)
 * Author URI: https://mintuicion.com
 * License: Proprietary - All rights reserved
 * License URI: https://mintuicion.com
 * Text Domain: ai-seo-autofill-demo
 * Domain Path: /languages
 */

/*
 * Copyright (c) 2026 Juan Jiménez-Castellanos-Carmona (Mintuicion). All rights reserved.
 * Published for portfolio and evaluation purposes only. Use, copying, modification
 * or distribution requires prior written permission from the author.
 * See the LICENSE file in the repository root.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WCSAID {

	const OPT    = 'wcsaid_settings';
	const HOOK   = 'wcsaid_process_item';
	const GROUP  = 'wcsaid';
	const DOMAIN = 'ai-seo-autofill-demo';

	/** Demo limits. */
	const MAX_TOTAL = 10; // items processed in total.
	const MAX_BATCH = 3;  // items per batch or test.

	/** Campos SEO básicos. */
	const FIELDS = array( 'keyword', 'seo_title', 'meta_description' );

	/** Campos sociales (Open Graph / Facebook, X, WhatsApp...). */
	const SOCIAL = array( 'social_title', 'social_description', 'social_image' );

	/** Campos que se rellenan sin IA (imagen elegida del contenido y título de migas = título de la página). */
	const LOCAL = array( 'social_image', 'breadcrumb' );

	/** Dónde guarda cada plugin SEO los campos de entradas/páginas/productos (post meta). */
	const POST_META = array(
		'yoast'    => array(
			'keyword'          => '_yoast_wpseo_focuskw',
			'seo_title'        => '_yoast_wpseo_title',
			'meta_description' => '_yoast_wpseo_metadesc',
			'social_title'       => '_yoast_wpseo_opengraph-title',
			'social_description' => '_yoast_wpseo_opengraph-description',
			'social_image'       => '_yoast_wpseo_opengraph-image',
			'social_image_id'    => '_yoast_wpseo_opengraph-image-id',
			'x_title'            => '_yoast_wpseo_twitter-title',
			'x_description'      => '_yoast_wpseo_twitter-description',
			'x_image'            => '_yoast_wpseo_twitter-image',
			'x_image_id'         => '_yoast_wpseo_twitter-image-id',
			'breadcrumb'         => '_yoast_wpseo_bctitle',
		),
		'rankmath' => array(
			'keyword'          => 'rank_math_focus_keyword',
			'seo_title'        => 'rank_math_title',
			'meta_description' => 'rank_math_description',
			'social_title'       => 'rank_math_facebook_title',
			'social_description' => 'rank_math_facebook_description',
			'social_image'       => 'rank_math_facebook_image',
			'social_image_id'    => 'rank_math_facebook_image_id',
			'x_use_facebook'     => 'rank_math_twitter_use_facebook',
			'breadcrumb'         => 'rank_math_breadcrumb_title',
		),
	);

	/** Y de categorías/etiquetas/términos: Yoast usa la opción wpseo_taxonomy_meta; Rank Math, term meta. */
	const TERM_META = array(
		'yoast'    => array(
			'keyword'          => 'wpseo_focuskw',
			'seo_title'        => 'wpseo_title',
			'meta_description' => 'wpseo_desc',
			'social_title'       => 'wpseo_opengraph-title',
			'social_description' => 'wpseo_opengraph-description',
			'social_image'       => 'wpseo_opengraph-image',
			'social_image_id'    => 'wpseo_opengraph-image-id',
			'x_title'            => 'wpseo_twitter-title',
			'x_description'      => 'wpseo_twitter-description',
			'x_image'            => 'wpseo_twitter-image',
			'x_image_id'         => 'wpseo_twitter-image-id',
			'breadcrumb'         => 'wpseo_bctitle',
		),
		'rankmath' => array(
			'keyword'          => 'rank_math_focus_keyword',
			'seo_title'        => 'rank_math_title',
			'meta_description' => 'rank_math_description',
			'social_title'       => 'rank_math_facebook_title',
			'social_description' => 'rank_math_facebook_description',
			'social_image'       => 'rank_math_facebook_image',
			'social_image_id'    => 'rank_math_facebook_image_id',
			'x_use_facebook'     => 'rank_math_twitter_use_facebook',
			'breadcrumb'         => 'rank_math_breadcrumb_title',
		),
	);

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'load_textdomain_mofile', array( $this, 'mofile_fallback' ), 10, 2 );
		add_action( 'init', array( $this, 'load_textdomain' ), 1 );

		// Contenido nuevo o editado (entradas, páginas, productos...) y términos (categorías, etiquetas...).
		add_action( self::HOOK, array( $this, 'handle_job' ), 10, 2 );

		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'register_list_hooks' ) );
		add_action( 'admin_post_wcsaid_bulk', array( $this, 'do_bulk' ) );
		add_action( 'admin_post_wcsaid_test', array( $this, 'do_test' ) );
		add_action( 'admin_post_wcsaid_one', array( $this, 'do_one' ) );
		add_action( 'admin_notices', array( $this, 'list_notice' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Idioma (i18n): textos en inglés + traducción es_ES incluida         */
	/* ------------------------------------------------------------------ */

	public function load_textdomain() {
		load_plugin_textdomain( self::DOMAIN, false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	/** Cualquier variante es_* sin archivo propio usa la traducción es_ES incluida. */
	public function mofile_fallback( $mofile, $domain ) {
		if ( self::DOMAIN === $domain && ! file_exists( $mofile ) && 0 === strpos( basename( $mofile ), self::DOMAIN . '-es_' ) ) {
			$fallback = plugin_dir_path( __FILE__ ) . 'languages/' . self::DOMAIN . '-es_ES.mo';
			if ( file_exists( $fallback ) ) {
				return $fallback;
			}
		}
		return $mofile;
	}

	private static function is_spanish_site() {
		return 0 === strpos( determine_locale(), 'es' );
	}

	/* ------------------------------------------------------------------ */
	/* Ajustes                                                             */
	/* ------------------------------------------------------------------ */

	private function settings() {
		return wp_parse_args(
			get_option( self::OPT, array() ),
			array(
				'api_key'      => '',
				'model'        => 'gemini-flash-lite-latest',
				'language'     => self::is_spanish_site() ? 'español de España' : 'English',
				'context'      => '',
				'auto_on_save' => 0,
				'social'       => 1,
				'breadcrumb'   => 1,
				'media'        => 1,
				'seo_plugin'   => 'auto',
				'post_types'   => null, // null = por defecto (todos los públicos).
				'taxonomies'   => null, // null = categorías, etiquetas y las de WooCommerce.
			)
		);
	}

	private function api_key() {
		if ( defined( 'WCSAID_API_KEY' ) && WCSAID_API_KEY ) {
			return WCSAID_API_KEY;
		}
		return $this->settings()['api_key'];
	}

	public function register_settings() {
		register_setting(
			'wcsaid',
			self::OPT,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
	}

	public function sanitize_settings( $in ) {
		$old = $this->settings();
		$sp  = sanitize_key( $in['seo_plugin'] ?? 'auto' );
		return array(
			'api_key'      => ! empty( $in['api_key'] ) ? sanitize_text_field( $in['api_key'] ) : $old['api_key'],
			'model'        => sanitize_text_field( $in['model'] ?? $old['model'] ),
			'language'     => sanitize_text_field( $in['language'] ?? $old['language'] ),
			'context'      => sanitize_textarea_field( $in['context'] ?? '' ),
			'auto_on_save' => 0,
			'social'       => empty( $in['social'] ) ? 0 : 1,
			'breadcrumb'   => empty( $in['breadcrumb'] ) ? 0 : 1,
			'media'        => empty( $in['media'] ) ? 0 : 1,
			'seo_plugin'   => in_array( $sp, array( 'auto', 'yoast', 'rankmath' ), true ) ? $sp : 'auto',
			'post_types'   => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['post_types'] ?? array() ) ), $this->valid_post_types() ) ),
			'taxonomies'   => array_values( array_intersect( array_map( 'sanitize_key', (array) ( $in['taxonomies'] ?? array() ) ), $this->valid_taxonomies() ) ),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Qué contenido y qué plugin SEO                                      */
	/* ------------------------------------------------------------------ */

	/** Tipos de contenido que se pueden tratar (todos los públicos menos adjuntos). */
	private function valid_post_types() {
		$types = get_post_types( array( 'public' => true ) );
		unset( $types['attachment'] );
		return array_values( $types );
	}

	/** Taxonomías que se pueden tratar. */
	private function valid_taxonomies() {
		$tax = get_taxonomies( array( 'public' => true, 'show_ui' => true ) );
		unset( $tax['post_format'] );
		return array_values( $tax );
	}

	private function selected_post_types() {
		$valid = $this->valid_post_types();
		$sel   = $this->settings()['post_types'];
		return is_array( $sel ) ? array_values( array_intersect( $sel, $valid ) ) : $valid;
	}

	private function selected_taxonomies() {
		$valid = $this->valid_taxonomies();
		$sel   = $this->settings()['taxonomies'];
		if ( ! is_array( $sel ) ) {
			$sel = array( 'category', 'post_tag', 'product_cat', 'product_tag' );
		}
		return array_values( array_intersect( $sel, $valid ) );
	}

	/** Plugin SEO que se usará: 'yoast', 'rankmath' o '' si no hay ninguno compatible. */
	private function seo_plugin() {
		$yoast = defined( 'WPSEO_VERSION' ) || function_exists( 'YoastSEO' );
		$rm    = defined( 'RANK_MATH_VERSION' ) || class_exists( 'RankMath' );
		$pref  = $this->settings()['seo_plugin'];
		if ( 'yoast' === $pref && $yoast ) {
			return 'yoast';
		}
		if ( 'rankmath' === $pref && $rm ) {
			return 'rankmath';
		}
		if ( $rm && ! $yoast ) {
			return 'rankmath';
		}
		if ( $yoast ) {
			return 'yoast';
		}
		return $rm ? 'rankmath' : '';
	}

	private function seo_plugin_name( $sp ) {
		return 'rankmath' === $sp ? 'Rank Math' : ( 'yoast' === $sp ? 'Yoast SEO' : '' );
	}

	/* ------------------------------------------------------------------ */
	/* Elementos: "post:ID" (entrada, página, producto...) y "term:tax:ID"  */
	/* ------------------------------------------------------------------ */

	private function post_key( $id ) {
		return 'post:' . (int) $id;
	}

	private function media_key( $id ) {
		return 'media:' . (int) $id;
	}

	private function term_key( $id, $tax ) {
		return 'term:' . $tax . ':' . (int) $id;
	}

	/** Normaliza claves antiguas (solo ID numérico) y devuelve array( kind, id, tax ) o null. */
	private function parse_key( $key ) {
		if ( is_numeric( $key ) ) {
			return array( 'kind' => 'post', 'id' => (int) $key, 'tax' => '' );
		}
		$p = explode( ':', (string) $key );
		if ( 'post' === $p[0] && isset( $p[1] ) ) {
			return array( 'kind' => 'post', 'id' => (int) $p[1], 'tax' => '' );
		}
		if ( 'media' === $p[0] && isset( $p[1] ) ) {
			return array( 'kind' => 'media', 'id' => (int) $p[1], 'tax' => '' );
		}
		if ( 'term' === $p[0] && isset( $p[2] ) ) {
			return array( 'kind' => 'term', 'id' => (int) $p[2], 'tax' => $p[1] );
		}
		return null;
	}

	private function norm_key( $key ) {
		return is_numeric( $key ) ? $this->post_key( $key ) : (string) $key;
	}

	private function item_title( $it ) {
		if ( 'post' === $it['kind'] || 'media' === $it['kind'] ) {
			return get_the_title( $it['id'] );
		}
		$t = get_term( $it['id'], $it['tax'] );
		return ( $t && ! is_wp_error( $t ) ) ? $t->name : '';
	}

	private function item_link( $it ) {
		return 'term' !== $it['kind'] ? get_edit_post_link( $it['id'] ) : get_edit_term_link( $it['id'], $it['tax'] );
	}

	private function item_type_label( $it ) {
		if ( 'media' === $it['kind'] ) {
			return __( 'Image', 'ai-seo-autofill-demo' );
		}
		if ( 'post' === $it['kind'] ) {
			$o = get_post_type_object( get_post_type( $it['id'] ) );
		} else {
			$o = get_taxonomy( $it['tax'] );
		}
		return ( $o && ! empty( $o->labels->singular_name ) ) ? $o->labels->singular_name : '';
	}

	private function item_exists( $it ) {
		if ( 'post' === $it['kind'] || 'media' === $it['kind'] ) {
			return (bool) get_post( $it['id'] );
		}
		$t = get_term( $it['id'], $it['tax'] );
		return $t && ! is_wp_error( $t );
	}

	/* ---- Lectura y escritura del SEO, según el plugin ---- */

	/** Campos que se gestionan según los ajustes (con o sin campos sociales). */
	private function fields() {
		$s = $this->settings();
		$f = $s['social'] ? array_merge( self::FIELDS, self::SOCIAL ) : self::FIELDS;
		if ( $s['breadcrumb'] ) {
			$f[] = 'breadcrumb';
		}
		return $f;
	}

	/** Nombre de la clave meta de un campo en el plugin SEO indicado. */
	private function meta_key( $it, $sp, $field ) {
		$map = 'post' === $it['kind'] ? self::POST_META : self::TERM_META;
		return $map[ $sp ][ $field ] ?? '';
	}

	private function seo_get( $it, $field, $sp ) {
		return $this->raw_get( $it, $sp, $this->meta_key( $it, $sp, $field ) );
	}

	/** Lee una clave meta concreta del plugin SEO (en entradas, term meta o la opción de Yoast). */
	private function raw_get( $it, $sp, $key ) {
		if ( 'post' === $it['kind'] ) {
			return trim( (string) get_post_meta( $it['id'], $key, true ) );
		}
		if ( 'rankmath' === $sp ) {
			return trim( (string) get_term_meta( $it['id'], $key, true ) );
		}
		$all = get_option( 'wpseo_taxonomy_meta', array() );
		$row = $all[ $it['tax'] ][ $it['id'] ] ?? array();
		return trim( (string) ( $row[ $key ] ?? '' ) );
	}

	/** ¿Falta algún campo? (la imagen social solo cuenta si se encuentra una imagen). */
	private function needs_work( $key ) {
		$it = $this->parse_key( $key );
		if ( $it && 'media' === $it['kind'] ) {
			return wp_attachment_is_image( $it['id'] ) && $this->media_needs_work( $it['id'] );
		}
		$sp = $this->seo_plugin();
		if ( ! $it || ! $sp ) {
			return false;
		}
		foreach ( $this->fields() as $field ) {
			if ( '' !== $this->seo_get( $it, $field, $sp ) ) {
				continue;
			}
			if ( 'breadcrumb' === $field && '' === $this->item_title( $it ) ) {
				continue;
			}
			if ( 'social_image' === $field && ! $this->find_image( $it ) ) {
				continue;
			}
			return true;
		}
		return false;
	}

	/** Convierte campo => valor en clave meta => valor (la imagen social ocupa dos claves: URL e ID). */
	private function expand( $it, $sp, $values ) {
		$out = array();
		foreach ( $values as $field => $value ) {
			if ( 'social_image' === $field ) {
				$out[ $this->meta_key( $it, $sp, 'social_image' ) ]    = $value['url'];
				$out[ $this->meta_key( $it, $sp, 'social_image_id' ) ] = $value['id'] ? (string) (int) $value['id'] : '';
			} else {
				$out[ $this->meta_key( $it, $sp, $field ) ] = $value;
			}
		}
		// X (Twitter): los mismos valores que Facebook. Yoast tiene campos propios; Rank Math "usa los de Facebook".
		if ( 'yoast' === $sp ) {
			foreach ( array( 'social_title' => 'x_title', 'social_description' => 'x_description' ) as $from => $to ) {
				if ( isset( $values[ $from ] ) ) {
					$out[ $this->meta_key( $it, $sp, $to ) ] = $values[ $from ];
				}
			}
			if ( isset( $values['social_image'] ) ) {
				$out[ $this->meta_key( $it, $sp, 'x_image' ) ]    = $values['social_image']['url'];
				$out[ $this->meta_key( $it, $sp, 'x_image_id' ) ] = $values['social_image']['id'] ? (string) (int) $values['social_image']['id'] : '';
			}
		} elseif ( array_intersect( array_keys( $values ), self::SOCIAL ) ) {
			$k = $this->meta_key( $it, $sp, 'x_use_facebook' );
			if ( '' === $this->raw_get( $it, $sp, $k ) ) {
				$out[ $k ] = 'on';
			}
		}
		return $out;
	}

	/** Guarda los campos indicados ( campo => valor ). */
	private function seo_apply( $it, $sp, $values ) {
		$meta = $this->expand( $it, $sp, $values );
		if ( 'post' === $it['kind'] ) {
			foreach ( $meta as $k => $v ) {
				update_post_meta( $it['id'], $k, $v );
			}
			return;
		}
		if ( 'rankmath' === $sp ) {
			foreach ( $meta as $k => $v ) {
				update_term_meta( $it['id'], $k, $v );
			}
			return;
		}
		// Yoast: los términos se guardan en la opción wpseo_taxonomy_meta.
		if ( class_exists( 'WPSEO_Taxonomy_Meta' ) && method_exists( 'WPSEO_Taxonomy_Meta', 'set_values' ) ) {
			WPSEO_Taxonomy_Meta::set_values( $it['id'], $it['tax'], $meta );
			return;
		}
		$all = get_option( 'wpseo_taxonomy_meta', array() );
		$all[ $it['tax'] ][ $it['id'] ] = array_merge( $all[ $it['tax'] ][ $it['id'] ] ?? array(), $meta );
		update_option( 'wpseo_taxonomy_meta', $all );
	}

	/**
	 * Imagen para redes sociales: array( 'id' => int, 'url' => string ) o null.
	 * Contenido: imagen destacada (en productos, la principal), si no la primera de la galería del producto
	 * y si no la primera imagen del contenido. Términos: su miniatura (categorías de producto) o la imagen
	 * del primer contenido que la tenga.
	 */
	private function find_image( $it, $depth = 0 ) {
		if ( 'term' === $it['kind'] ) {
			$tid = (int) get_term_meta( $it['id'], 'thumbnail_id', true );
			if ( $tid && wp_get_attachment_url( $tid ) ) {
				return array( 'id' => $tid, 'url' => wp_get_attachment_url( $tid ) );
			}
			if ( $depth > 0 ) {
				return null;
			}
			$ids = get_posts(
				array(
					'post_type'      => 'any',
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'posts_per_page' => 8,
					'no_found_rows'  => true,
					'tax_query'      => array( array( 'taxonomy' => $it['tax'], 'terms' => array( $it['id'] ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);
			foreach ( (array) $ids as $pid ) {
				$img = $this->find_image( array( 'kind' => 'post', 'id' => (int) $pid, 'tax' => '' ), 1 );
				if ( $img ) {
					return $img;
				}
			}
			return null;
		}

		$post = get_post( $it['id'] );
		if ( ! $post ) {
			return null;
		}
		$aid = (int) get_post_thumbnail_id( $it['id'] );
		if ( ! $aid && 'product' === $post->post_type && function_exists( 'wc_get_product' ) ) {
			$p = wc_get_product( $it['id'] );
			if ( $p ) {
				$gal = $p->get_gallery_image_ids();
				$aid = $gal ? (int) $gal[0] : 0;
			}
		}
		if ( $aid && wp_get_attachment_url( $aid ) ) {
			return array( 'id' => $aid, 'url' => wp_get_attachment_url( $aid ) );
		}

		// Primera imagen que aparece en el contenido.
		if ( preg_match( '/<img\b[^>]*>/i', (string) $post->post_content, $tag ) ) {
			$id = preg_match( '/wp-image-(\d+)/', $tag[0], $m ) ? (int) $m[1] : 0;
			if ( $id && wp_get_attachment_url( $id ) ) {
				return array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) );
			}
			if ( preg_match( '/\ssrc=["\']([^"\']+)["\']/i', $tag[0], $m ) ) {
				$src = html_entity_decode( $m[1] );
				if ( 0 === strpos( $src, '//' ) ) {
					$src = 'https:' . $src;
				} elseif ( 0 === strpos( $src, '/' ) ) {
					$src = home_url( $src );
				}
				if ( 0 === strpos( $src, 'http' ) ) {
					return array( 'id' => (int) attachment_url_to_postid( $src ), 'url' => $src );
				}
			}
		}
		return null;
	}

	/** Pide a Yoast que regenere su indexable para que el cambio se refleje al instante. */
	private function refresh_indexable( $it, $sp ) {
		if ( 'yoast' !== $sp ) {
			return;
		}
		try {
			if ( function_exists( 'YoastSEO' ) ) {
				$class = 'post' === $it['kind'] ? \Yoast\WP\SEO\Watchers\Indexable_Post_Watcher::class : \Yoast\WP\SEO\Watchers\Indexable_Term_Watcher::class;
				YoastSEO()->classes->get( $class )->build_indexable( $it['id'] );
			}
		} catch ( \Throwable $e ) {
			// Si falla, 'wp yoast index --reindex' lo resuelve.
		}
	}

	/* ------------------------------------------------------------------ */
	/* Contenido nuevo o editado                                           */
	/* ------------------------------------------------------------------ */

	/** Encola un elemento en segundo plano. Devuelve false si ya estaba en cola. */
	private function queue_item( $key, $overwrite = 0, $delay = 0 ) {
		if ( as_has_scheduled_action( self::HOOK, array( $key, (int) $overwrite ), self::GROUP ) ) {
			return false;
		}
		$this->clear_error( $key );
		as_schedule_single_action( time() + $delay, self::HOOK, array( $key, (int) $overwrite ), self::GROUP );
		return true;
	}

	/* ---- Errores por elemento (se muestran en el panel) ---- */

	private function clear_error( $key ) {
		$errs = get_option( 'wcsaid_errors', array() );
		if ( isset( $errs[ $key ] ) ) {
			unset( $errs[ $key ] );
			update_option( 'wcsaid_errors', $errs, false );
		}
	}

	/** Trabajo en segundo plano con reintentos (máx. 5). */
	public function handle_job( $key, $overwrite = 0 ) {
		$key    = $this->norm_key( $key );
		$result = $this->process( $key, (bool) $overwrite, false );

		if ( is_wp_error( $result ) ) {
			$errs  = get_option( 'wcsaid_errors', array() );
			$tries = (int) ( $errs[ $key ]['tries'] ?? 0 ) + 1;
			$errs[ $key ] = array( 'tries' => $tries, 'msg' => $result->get_error_message(), 'at' => time() );
			if ( count( $errs ) > 50 ) {
				$errs = array_slice( $errs, -50, null, true );
			}
			update_option( 'wcsaid_errors', $errs, false );
			error_log( "[WCSAID] Item $key: " . $result->get_error_message() );

			$fatal = in_array( $result->get_error_code(), array( 'wcsaid_nop', 'wcsaid_noseo', 'wcsaid_demo' ), true );
			if ( $tries < 5 && ! $fatal ) {
				as_schedule_single_action( time() + 300 * $tries, self::HOOK, array( $key, (int) $overwrite ), self::GROUP );
			}
			return;
		}

		$this->clear_error( $key );
	}

	/* ------------------------------------------------------------------ */
	/* Núcleo: generar y guardar                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * @return array|WP_Error
	 */
	public function process( $key, $overwrite = false, $dry_run = false ) {
		$overwrite = false; // Demo: never overwrites fields that already have text.
		$it        = $this->parse_key( $key );
		if ( ! $it || ! $this->item_exists( $it ) ) {
			return new WP_Error( 'wcsaid_nop', __( 'Item not found.', 'ai-seo-autofill-demo' ) );
		}
		if ( ! $dry_run && $this->demo_used() >= self::MAX_TOTAL ) {
			return new WP_Error(
				'wcsaid_demo',
				sprintf(
					/* translators: %d: maximum number of items */
					__( 'Demo limit reached: this demo version processes at most %d items in total.', 'ai-seo-autofill-demo' ),
					self::MAX_TOTAL
				)
			);
		}
		$sp = $this->seo_plugin();
		if ( ! $sp && 'media' !== $it['kind'] ) {
			return new WP_Error( 'wcsaid_noseo', __( 'No supported SEO plugin (Yoast SEO or Rank Math) is active.', 'ai-seo-autofill-demo' ) );
		}
		if ( 'media' === $it['kind'] ) {
			return $this->process_media( $key, $it, $overwrite, $dry_run );
		}

		$title   = trim( wp_strip_all_tags( $this->item_title( $it ) ) );
		$current = array();
		$wanted  = array();
		$image   = in_array( 'social_image', $this->fields(), true ) ? $this->find_image( $it ) : null;
		foreach ( $this->fields() as $field ) {
			$current[ $field ] = $this->seo_get( $it, $field, $sp );
			if ( 'social_image' === $field && ! $image ) {
				continue; // Sin imagen que usar, no hay nada que rellenar.
			}
			if ( 'breadcrumb' === $field && '' === $title ) {
				continue;
			}
			if ( $overwrite || '' === $current[ $field ] ) {
				$wanted[] = $field;
			}
		}
		if ( ! $wanted ) {
			return array( 'skipped' => true );
		}

		// Si ya hay keyword y no se sobrescribe, la respetamos y la usamos como guía (en Rank Math, solo la principal).
		$kw_hint = ( ! $overwrite && $current['keyword'] ) ? trim( explode( ',', $current['keyword'] )[0] ) : '';

		$t0  = microtime( true );
		$gen = array();
		if ( array_diff( $wanted, self::LOCAL ) ) { // Solo la imagen y las migas no necesitan IA.
			$gen = $this->generate( $it, $kw_hint );
			if ( is_wp_error( $gen ) ) {
				return $gen;
			}
		}
		$secs = microtime( true ) - $t0;

		if ( ! $dry_run ) {
			$values = array();
			foreach ( $wanted as $field ) {
				if ( 'social_image' === $field ) {
					$values[ $field ] = $image;
				} elseif ( 'breadcrumb' === $field ) {
					$values[ $field ] = $title;
				} elseif ( 'keyword' === $field && 'rankmath' === $sp && ! empty( $gen['secondary'] ) ) {
					$values[ $field ] = $gen['keyword'] . ',' . implode( ',', $gen['secondary'] ); // Rank Math guarda varias, separadas por comas.
				} else {
					$values[ $field ] = $gen[ $field ];
				}
			}
			$this->seo_apply( $it, $sp, $values );
			$this->refresh_indexable( $it, $sp );
			$this->record_run( $this->norm_key( $key ), $secs );
		}

		$gen['social_image_url'] = $image ? $image['url'] : '';
		$gen['applied']          = $wanted;
		return $gen;
	}

	/* ---- Biblioteca de medios: título, texto alternativo, leyenda y descripción ---- */

	/** Valores actuales. El título cuenta como vacío si está vacío o es solo el nombre del archivo. */
	private function media_get( $id ) {
		$p    = get_post( $id );
		$file = get_attached_file( $id );
		$name = $file ? sanitize_title( pathinfo( $file, PATHINFO_FILENAME ) ) : '';
		$tit  = trim( (string) $p->post_title );
		return array(
			'alt'         => trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ),
			'title'       => ( '' === $tit || sanitize_title( $tit ) === $name ) ? '' : $tit,
			'caption'     => trim( (string) $p->post_excerpt ),
			'description' => trim( (string) $p->post_content ),
		);
	}

	private function media_needs_work( $id ) {
		foreach ( $this->media_get( $id ) as $v ) {
			if ( '' === $v ) {
				return true;
			}
		}
		return false;
	}

	/** Copia reducida de la imagen para enviarla a la IA (JPEG, PNG o WebP de hasta 3,5 MB); null si no se puede. */
	private function media_inline( $id ) {
		$mime = get_post_mime_type( $id );
		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
			return null;
		}
		$file = get_attached_file( $id );
		if ( ! $file ) {
			return null;
		}
		$m = image_get_intermediate_size( $id, 'medium' );
		if ( $m && ! empty( $m['file'] ) && is_readable( dirname( $file ) . '/' . $m['file'] ) ) {
			$file = dirname( $file ) . '/' . $m['file'];
		}
		if ( ! is_readable( $file ) || filesize( $file ) > 3500000 ) {
			return null;
		}
		$data = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return false === $data ? null : array( 'mime' => $mime, 'data' => base64_encode( $data ) );
	}

	private function process_media( $key, $it, $overwrite, $dry_run ) {
		$id      = $it['id'];
		$wanted  = array();
		foreach ( $this->media_get( $id ) as $field => $v ) {
			if ( $overwrite || '' === $v ) {
				$wanted[] = $field;
			}
		}
		if ( ! $wanted ) {
			return array( 'skipped' => true );
		}

		$t0  = microtime( true );
		$gen = $this->generate_media( $id );
		if ( is_wp_error( $gen ) ) {
			return $gen;
		}
		$secs = microtime( true ) - $t0;

		if ( ! $dry_run ) {
			$post = array();
			if ( in_array( 'title', $wanted, true ) ) {
				$post['post_title'] = $gen['title'];
			}
			if ( in_array( 'caption', $wanted, true ) ) {
				$post['post_excerpt'] = $gen['caption'];
			}
			if ( in_array( 'description', $wanted, true ) ) {
				$post['post_content'] = $gen['description'];
			}
			if ( $post ) {
				$post['ID'] = $id;
				wp_update_post( wp_slash( $post ) );
			}
			if ( in_array( 'alt', $wanted, true ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $gen['alt'] ) );
			}
			$this->record_run( $this->media_key( $id ), $secs );
		}

		$gen['media']   = true;
		$gen['thumb']   = wp_get_attachment_image_url( $id, 'thumbnail' );
		$gen['applied'] = $wanted;
		return $gen;
	}

	/** @return array|WP_Error alt, title, caption, description */
	private function generate_media( $id ) {
		$s    = $this->settings();
		$p    = get_post( $id );
		$file = $p ? pathinfo( (string) get_attached_file( $id ), PATHINFO_FILENAME ) : '';

		$use = $p && $p->post_parent ? get_the_title( $p->post_parent ) : '';
		if ( '' === $use ) {
			$q = get_posts( array( 'post_type' => 'any', 'post_status' => 'any', 'meta_key' => '_thumbnail_id', 'meta_value' => $id, 'fields' => 'ids', 'posts_per_page' => 1, 'no_found_rows' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			$use = $q ? get_the_title( $q[0] ) : '';
		}

		$system  = "Eres un experto en SEO y accesibilidad web. Idioma de salida: {$s['language']}.\n";
		$system .= "Te doy una imagen de la biblioteca de medios de un sitio WordPress (si no puedes verla, solo su nombre de archivo y dónde se usa). Responde ÚNICAMENTE con un objeto JSON válido, sin texto adicional ni markdown, con estas claves:\n";
		$system .= "- \"alt\": texto alternativo que describe lo que se ve, de MÁXIMO 125 caracteres, sin empezar por \"imagen de\" ni \"foto de\".\n";
		$system .= "- \"title\": título breve y descriptivo de la imagen, de MÁXIMO 70 caracteres, sin extensión ni guiones bajos.\n";
		$system .= "- \"caption\": leyenda (pie de foto) de una sola frase, de MÁXIMO 150 caracteres.\n";
		$system .= "- \"description\": descripción de 1 o 2 frases, de MÁXIMO 300 caracteres.\n";
		$system .= 'Reglas: describe solo lo que realmente se ve o se deduce del contexto, no inventes datos ni marcas, sin emojis, sin comillas dobles dentro de los valores.';
		if ( $s['context'] ) {
			$system .= "\nContexto del sitio: " . $s['context'];
		}
		$user = "Nombre del archivo: {$file}\n" . ( $use ? "Se usa en: {$use}\n" : '' ) . 'Describe la imagen.';

		$msg = array( 'role' => 'user', 'content' => $user );
		$img = $this->media_inline( $id );
		if ( $img ) {
			$msg['image'] = $img;
		}
		$text = $this->call_api( $system, array( $msg ) );
		if ( is_wp_error( $text ) && $img ) { // Si la IA rechaza la imagen, se reintenta solo con el contexto.
			unset( $msg['image'] );
			$text = $this->call_api( $system, array( $msg ) );
		}
		if ( is_wp_error( $text ) ) {
			return $text;
		}
		$data = $this->parse_json( $text );
		if ( ! $data ) {
			return new WP_Error( 'wcsaid_json', __( 'The AI did not return valid JSON.', 'ai-seo-autofill-demo' ) );
		}
		$out = array(
			'alt'         => $this->clean( $data['alt'] ?? '', 125 ),
			'title'       => $this->clean( $data['title'] ?? '', 70 ),
			'caption'     => $this->clean( $data['caption'] ?? '', 150 ),
			'description' => $this->clean( $data['description'] ?? '', 300 ),
		);
		if ( ! $out['alt'] ) {
			return new WP_Error( 'wcsaid_empty', __( 'The AI returned empty fields.', 'ai-seo-autofill-demo' ) );
		}
		foreach ( array( 'title', 'caption', 'description' ) as $f ) {
			if ( ! $out[ $f ] ) {
				$out[ $f ] = $out['alt'];
			}
		}
		return $out;
	}

	/** Datos del elemento que se envían a la IA. */
	private function context( $it ) {
		$ctx = array( 'label' => $this->item_type_label( $it ), 'title' => $this->item_title( $it ), 'cats' => '', 'text' => '' );

		if ( 'post' === $it['kind'] ) {
			$post = get_post( $it['id'] );
			$text = '';
			if ( 'product' === $post->post_type && function_exists( 'wc_get_product' ) && wc_get_product( $it['id'] ) ) {
				$text = trim( wp_strip_all_tags( wc_get_product( $it['id'] )->get_short_description() ) );
			} elseif ( '' !== trim( (string) $post->post_excerpt ) ) {
				$text = trim( wp_strip_all_tags( $post->post_excerpt ) );
			}
			if ( '' === $text ) {
				$text = trim( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) );
				$text = preg_replace( '/\s+/', ' ', $text );
			}
			$ctx['text'] = mb_substr( $text, 0, 600 );

			$names = array();
			foreach ( get_object_taxonomies( $post->post_type, 'objects' ) as $tax ) {
				if ( empty( $tax->hierarchical ) ) {
					continue;
				}
				$terms = wp_get_post_terms( $it['id'], $tax->name, array( 'fields' => 'names' ) );
				if ( ! is_wp_error( $terms ) ) {
					$names = array_merge( $names, $terms );
				}
			}
			$ctx['cats'] = implode( ', ', array_slice( $names, 0, 8 ) );
			return $ctx;
		}

		// Término: nombre, descripción, categoría padre y algunos contenidos que contiene.
		$term = get_term( $it['id'], $it['tax'] );
		$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $term->description ) ) );
		if ( $term->parent ) {
			$parent = get_term( $term->parent, $it['tax'] );
			if ( $parent && ! is_wp_error( $parent ) ) {
				$ctx['cats'] = $parent->name;
			}
		}
		$ids = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => 8,
				'no_found_rows'  => true,
				'tax_query'      => array( array( 'taxonomy' => $it['tax'], 'terms' => array( $it['id'] ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		$titles = array();
		foreach ( (array) $ids as $pid ) {
			$titles[] = get_the_title( $pid );
		}
		if ( $titles ) {
			$text .= ( '' !== $text ? ' ' : '' ) . 'Contenido: ' . implode( ' | ', $titles ) . '.';
		}
		$ctx['text'] = mb_substr( $text, 0, 600 );
		return $ctx;
	}

	/**
	 * Llama a la IA y devuelve keyword / seo_title / meta_description validados.
	 *
	 * @return array|WP_Error
	 */
	public function generate( $it, $kw_hint = '' ) {
		$s   = $this->settings();
		$ctx = $this->context( $it );
		$sec = ( 'rankmath' === $this->seo_plugin() && ! $kw_hint ); // Rank Math admite varias palabras clave.

		$system  = "Eres un experto en SEO para sitios web WordPress (tiendas online WooCommerce, blogs y páginas). Idioma de salida: {$s['language']}.\n";
		$system .= "Responde ÚNICAMENTE con un objeto JSON válido, sin texto adicional ni markdown, con estas claves:\n";
		$system .= "- \"keyword\": palabra clave de enfoque, 2 a 4 palabras, en minúsculas, extraída del título o nombre del contenido (la búsqueda más natural que haría un usuario).\n";
		$system .= "- \"seo_title\": título SEO de MÁXIMO 60 caracteres, que incluya la keyword de forma natural, sin comillas ni nombre del sitio.\n";
		$system .= "- \"meta_description\": entre 120 y 150 caracteres (nunca más de 150), resumen atractivo del contenido o descripción, que incluya la keyword y termine con una llamada a la acción suave.\n";
		if ( $sec ) {
			$system .= "- \"secondary_keywords\": lista (array JSON) de 2 o 3 palabras clave secundarias relacionadas, de 2 a 4 palabras cada una, en minúsculas y distintas de la principal.\n";
		}
		if ( $s['social'] ) {
			$system .= "- \"social_title\": título para redes sociales (Facebook, X, WhatsApp), de MÁXIMO 60 caracteres, más atractivo y directo que el título SEO, sin comillas.\n";
			$system .= "- \"social_description\": descripción para redes sociales, entre 100 y 160 caracteres (nunca más de 160), tono cercano, sin emojis.\n";
		}
		$system .= "Reglas: no inventes datos (precios, ofertas, envíos gratis, materiales o características que no aparezcan en el texto), sin emojis, sin comillas dobles dentro de los valores.";
		if ( $s['context'] ) {
			$system .= "\nContexto del sitio: " . $s['context'];
		}

		$user  = "Tipo de contenido: {$ctx['label']}\n";
		$user .= "Título o nombre: {$ctx['title']}\n";
		$user .= $ctx['cats'] ? "Categorías o relación: {$ctx['cats']}\n" : '';
		$user .= $kw_hint ? "Palabra clave ya definida (úsala tal cual y no la cambies): {$kw_hint}\n" : '';
		$user .= "Descripción o contenido: " . ( $ctx['text'] ?: '(vacío; básate solo en el título)' );

		$messages = array( array( 'role' => 'user', 'content' => $user ) );
		$data     = null;

		for ( $i = 0; $i < 2; $i++ ) {
			$text = $this->call_api( $system, $messages );
			if ( is_wp_error( $text ) ) {
				return $text;
			}
			$data = $this->parse_json( $text );
			if ( ! $data ) {
				return new WP_Error( 'wcsaid_json', __( 'The AI did not return valid JSON.', 'ai-seo-autofill-demo' ) );
			}
			$len = mb_strlen( trim( wp_strip_all_tags( (string) ( $data['meta_description'] ?? '' ) ) ) );
			if ( $len > 0 && $len <= 155 ) {
				break;
			}
			// Demasiado larga: un reintento pidiendo que la acorte.
			$messages[] = array( 'role' => 'assistant', 'content' => $text );
			$messages[] = array(
				'role'    => 'user',
				'content' => "La meta_description tiene {$len} caracteres. Reescríbela con un máximo de 150 y devuelve el JSON completo.",
			);
		}

		$out = array(
			'keyword'          => $kw_hint ?: $this->clean( $data['keyword'] ?? '', 60 ),
			'seo_title'        => $this->clean( $data['seo_title'] ?? '', 60 ),
			'meta_description' => $this->clean( $data['meta_description'] ?? '', 155 ),
		);

		if ( ! $out['keyword'] || ! $out['seo_title'] || ! $out['meta_description'] ) {
			return new WP_Error( 'wcsaid_empty', __( 'The AI returned empty fields.', 'ai-seo-autofill-demo' ) );
		}
		$out['keyword'] = mb_strtolower( $out['keyword'] );
		if ( $s['social'] ) {
			$out['social_title']       = $this->clean( $data['social_title'] ?? '', 60 ) ?: $out['seo_title'];
			$out['social_description'] = $this->clean( $data['social_description'] ?? '', 160 ) ?: $out['meta_description'];
		}
		if ( $sec ) {
			$out['secondary'] = array();
			foreach ( (array) ( $data['secondary_keywords'] ?? array() ) as $kw ) {
				$kw = mb_strtolower( str_replace( ',', ' ', $this->clean( is_scalar( $kw ) ? $kw : '', 60 ) ) );
				if ( '' !== $kw && $kw !== $out['keyword'] && ! in_array( $kw, $out['secondary'], true ) && count( $out['secondary'] ) < 3 ) {
					$out['secondary'][] = $kw;
				}
			}
		}

		return $out;
	}

	/** Limpia y recorta (en límite de palabra) a $max caracteres. */
	private function clean( $text, $max ) {
		$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $text ) ) );
		$text = trim( $text, " \"'“”" );
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut   = mb_substr( $text, 0, $max );
		$space = mb_strrpos( $cut, ' ' );
		if ( false !== $space && $space > $max * 0.6 ) {
			$cut = mb_substr( $cut, 0, $space );
		}
		return rtrim( $cut, " ,;:-–" );
	}

	private function parse_json( $text ) {
		if ( preg_match( '/\{.*\}/s', (string) $text, $m ) ) {
			$d = json_decode( $m[0], true );
			return is_array( $d ) ? $d : null;
		}
		return null;
	}

	/** @return string|WP_Error */
	private function call_api( $system, $messages ) {
		$key = $this->api_key();
		if ( ! $key ) {
			return new WP_Error( 'wcsaid_nokey', __( 'The Gemini API key is missing.', 'ai-seo-autofill-demo' ) );
		}

		// Formato Gemini: el rol del asistente se llama "model".
		$contents = array();
		foreach ( $messages as $m ) {
			$parts = array( array( 'text' => $m['content'] ) );
			if ( ! empty( $m['image'] ) ) {
				$parts[] = array( 'inline_data' => array( 'mime_type' => $m['image']['mime'], 'data' => $m['image']['data'] ) );
			}
			$contents[] = array(
				'role'  => 'assistant' === $m['role'] ? 'model' : 'user',
				'parts' => $parts,
			);
		}

		$model = rawurlencode( $this->settings()['model'] );
		$res   = wp_remote_post(
			"https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent",
			array(
				'timeout' => 45,
				'headers' => array(
					'content-type'   => 'application/json',
					'x-goog-api-key' => $key,
				),
				'body'    => wp_json_encode(
					array(
						'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
						'contents'          => $contents,
						'generationConfig'  => array(
							'temperature'      => 0.7,
							'maxOutputTokens'  => 1500,
							'responseMimeType' => 'application/json',
						),
					)
				),
			)
		);

		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( 200 !== $code ) {
			$hint = 429 === $code ? ' ' . __( '(free-tier limit; it will be retried later)', 'ai-seo-autofill-demo' ) : '';
			return new WP_Error( 'wcsaid_api', 'Gemini ' . $code . ': ' . ( $body['error']['message'] ?? __( 'unknown error', 'ai-seo-autofill-demo' ) ) . $hint );
		}

		$text = '';
		foreach ( (array) ( $body['candidates'][0]['content']['parts'] ?? array() ) as $part ) {
			if ( isset( $part['text'] ) && empty( $part['thought'] ) ) {
				$text .= $part['text'];
			}
		}
		if ( '' === trim( $text ) ) {
			return new WP_Error( 'wcsaid_empty_resp', sprintf( /* translators: %s: finish reason */ __( 'Gemini returned an empty response (%s).', 'ai-seo-autofill-demo' ), $body['candidates'][0]['finishReason'] ?? __( 'no reason given', 'ai-seo-autofill-demo' ) ) );
		}
		return $text;
	}

	/* ------------------------------------------------------------------ */
	/* Contenido existente                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Grupos de contenido tratables, con los elementos a los que les falta SEO.
	 * Cada grupo: scope ('pt:slug' o 'tax:slug'), label, total, keys (todos) y pending (con campos vacíos).
	 */
	private function groups( $only_scope = '' ) {
		$groups = array();

		foreach ( $this->selected_post_types() as $pt ) {
			$scope = 'pt:' . $pt;
			if ( '' !== $only_scope && $only_scope !== $scope ) {
				continue;
			}
			$ids = get_posts(
				array(
					'post_type'        => $pt,
					'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'fields'           => 'ids',
					'posts_per_page'   => -1,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'no_found_rows'    => true,
					'suppress_filters' => true,
				)
			);
			$obj    = get_post_type_object( $pt );
			$groups[] = $this->build_group( $scope, $obj ? $obj->labels->name : $pt, 'post', array_map( array( $this, 'post_key' ), (array) $ids ), (array) $ids );
		}

		foreach ( $this->selected_taxonomies() as $tax ) {
			$scope = 'tax:' . $tax;
			if ( '' !== $only_scope && $only_scope !== $scope ) {
				continue;
			}
			$ids = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false, 'fields' => 'ids' ) );
			$ids = is_wp_error( $ids ) ? array() : array_map( 'intval', (array) $ids );
			$obj = get_taxonomy( $tax );
			$keys = array();
			foreach ( $ids as $id ) {
				$keys[] = $this->term_key( $id, $tax );
			}
			$groups[] = $this->build_group( $scope, $obj ? $obj->labels->name : $tax, 'term', $keys, $ids );
		}

		if ( $this->settings()['media'] && ( '' === $only_scope || 'media' === $only_scope ) ) {
			$ids = get_posts(
				array(
					'post_type'        => 'attachment',
					'post_status'      => 'inherit',
					'post_mime_type'   => 'image',
					'fields'           => 'ids',
					'posts_per_page'   => -1,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'no_found_rows'    => true,
					'suppress_filters' => true,
				)
			);
			$groups[] = $this->build_group( 'media', __( 'Media library (images)', 'ai-seo-autofill-demo' ), 'post', array_map( array( $this, 'media_key' ), (array) $ids ), (array) $ids );
		}

		return $groups;
	}

	private function build_group( $scope, $label, $kind, $keys, $ids ) {
		$pending = array();
		foreach ( array_chunk( $keys, 500, true ) as $i => $chunk ) {
			$slice = array_slice( $ids, $i * 500, 500 );
			update_meta_cache( $kind, $slice ); // una sola consulta por bloque
			foreach ( $chunk as $key ) {
				if ( $this->needs_work( $key ) ) {
					$pending[] = $key;
				}
			}
		}
		return array( 'scope' => $scope, 'label' => $label, 'total' => count( $keys ), 'keys' => $keys, 'pending' => $pending );
	}

	/** Claves de los elementos con algún campo vacío (o todos si $overwrite). */
	public function pending_ids( $limit = -1, $overwrite = false, $scope = '' ) {
		$out = array();
		foreach ( $this->groups( $scope ) as $g ) {
			foreach ( $overwrite ? $g['keys'] : $g['pending'] as $key ) {
				$out[] = $key;
				if ( $limit > 0 && count( $out ) >= $limit ) {
					return $out;
				}
			}
		}
		return $out;
	}

	/** Ámbito recibido de un formulario, validado contra lo que está activado. */
	private function clean_scope( $raw ) {
		$raw = sanitize_text_field( (string) $raw );
		foreach ( $this->selected_post_types() as $pt ) {
			if ( 'pt:' . $pt === $raw ) {
				return $raw;
			}
		}
		foreach ( $this->selected_taxonomies() as $tax ) {
			if ( 'tax:' . $tax === $raw ) {
				return $raw;
			}
		}
		if ( 'media' === $raw && $this->settings()['media'] ) {
			return $raw;
		}
		return '';
	}

	public function do_bulk() {
		check_admin_referer( 'wcsaid_tools' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Insufficient permissions.', 'ai-seo-autofill-demo' ) );
		}
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			wp_die( __( 'Action Scheduler is not available (activate WooCommerce).', 'ai-seo-autofill-demo' ) );
		}

		// Lote: solo elementos con campos vacíos. 0 = todos los pendientes.
		$limit  = isset( $_POST['limit'] ) ? max( 1, min( self::MAX_BATCH, (int) $_POST['limit'] ) ) : self::MAX_BATCH;
		$limit  = min( $limit, max( 0, self::MAX_TOTAL - $this->demo_used() ) );
		if ( $limit < 1 ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'wcsaid', 'demo_limit' => 1 ), admin_url( 'options-general.php' ) ) );
			exit;
		}
		$scope  = $this->clean_scope( wp_unslash( $_POST['scope'] ?? '' ) );
		$i      = 0;
		$before = $this->queue_count();
		foreach ( $this->pending_ids( -1, false, $scope ) as $key ) {
			if ( $limit && $i >= $limit ) {
				break;
			}
			// Se salta los que ya están en cola, para que cada lote coja elementos nuevos.
			// Escalonado (8 s entre elementos, ~7 por minuto) para respetar el límite gratuito de Gemini.
			if ( $this->queue_item( $key, 0, $i * 8 ) ) {
				$i++;
			}
		}
		$this->track_batch( $i, $before );
		wp_safe_redirect( add_query_arg( array( 'page' => 'wcsaid', 'queued' => $i ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	/* ---- Selección manual: listados de contenido y de términos ---- */

	public function register_list_hooks() {
		foreach ( $this->selected_post_types() as $pt ) {
			add_filter( "bulk_actions-edit-{$pt}", array( $this, 'bulk_actions' ) );
			add_filter( "handle_bulk_actions-edit-{$pt}", array( $this, 'handle_bulk_actions' ), 10, 3 );
		}
		if ( $this->settings()['media'] ) {
			add_filter( 'bulk_actions-upload', array( $this, 'media_bulk_actions' ) );
			add_filter( 'handle_bulk_actions-upload', array( $this, 'handle_media_bulk_actions' ), 10, 3 );
		}
		foreach ( $this->selected_taxonomies() as $tax ) {
			add_filter( "{$tax}_row_actions", array( $this, 'term_row_actions' ), 10, 2 );
		}
	}

	/** Guarda estadísticas de cada elemento procesado (tiempo de la IA, último elemento...). */
	private function record_run( $key, $secs ) {
		$st = wp_parse_args(
			get_option( 'wcsaid_stats', array() ),
			array( 'count' => 0, 'total_time' => 0, 'last_key' => '', 'last_at' => 0, 'last_secs' => 0 )
		);
		$st['count']++;
		$st['total_time'] += $secs;
		$st['last_key']    = $key;
		$st['last_at']     = time();
		$st['last_secs']   = $secs;
		update_option( 'wcsaid_stats', $st, false );
	}

	/** Items processed (and saved) so far; the demo has a cap. */
	private function demo_used() {
		$st = get_option( 'wcsaid_stats', array() );
		return (int) ( $st['count'] ?? 0 );
	}

	/** Tareas pendientes en la cola. */
	private function queue_count() {
		if ( ! class_exists( 'ActionScheduler_Store' ) || ! function_exists( 'as_get_scheduled_actions' ) ) {
			return 0;
		}
		return count(
			as_get_scheduled_actions(
				array(
					'hook'     => self::HOOK,
					'status'   => ActionScheduler_Store::STATUS_PENDING,
					'per_page' => -1,
				),
				'ids'
			)
		);
	}

	/** Recuerda el tamaño del lote en curso para calcular el progreso. */
	private function track_batch( $n, $before ) {
		if ( $n <= 0 ) {
			return;
		}
		$b = get_option( 'wcsaid_batch', array() );
		if ( $before > 0 && ! empty( $b['total'] ) ) {
			$b['total'] += $n; // se añade a un lote que sigue en marcha
		} else {
			$b = array( 'total' => $n, 'started' => time() );
		}
		update_option( 'wcsaid_batch', $b, false );
	}

	public function bulk_actions( $actions ) {
		$actions['wcsaid_fill']  = __( 'Generate SEO with AI (empty fields only)', 'ai-seo-autofill-demo' );
		return $actions;
	}

	public function media_bulk_actions( $actions ) {
		$actions['wcsaid_fill']  = __( 'Generate image texts with AI (empty fields only)', 'ai-seo-autofill-demo' );
		return $actions;
	}

	public function handle_media_bulk_actions( $redirect, $action, $ids ) {
		return $this->handle_bulk_actions( $redirect, $action, $ids, 'media' );
	}

	public function handle_bulk_actions( $redirect, $action, $ids, $kind = 'post' ) {
		if ( ! in_array( $action, array( 'wcsaid_fill' ), true ) ) {
			return $redirect;
		}
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return $redirect;
		}
		$overwrite = 0;
		$ids       = array_slice( (array) $ids, 0, max( 0, min( self::MAX_BATCH, self::MAX_TOTAL - $this->demo_used() ) ) );
		$i         = 0;
		$before    = $this->queue_count();
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( $this->queue_item( 'media' === $kind ? $this->media_key( $id ) : $this->post_key( $id ), $overwrite, $i * 8 ) ) {
				$i++;
			}
		}
		$this->track_batch( $i, $before );
		return add_query_arg( 'wcsaid_queued', $i, $redirect );
	}

	/** Enlace "Generar SEO con IA" en cada fila de los listados de categorías, etiquetas, etc. */
	public function term_row_actions( $actions, $term ) {
		if ( ! $this->seo_plugin() || ! current_user_can( 'edit_term', $term->term_id ) ) {
			return $actions;
		}
		$key = $this->term_key( $term->term_id, $term->taxonomy );
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=wcsaid_one&key=' . rawurlencode( $key ) ), 'wcsaid_one_' . $key );
		$actions['wcsaid'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Generate SEO with AI', 'ai-seo-autofill-demo' ) . '</a>';
		return $actions;
	}

	/** Encola un único elemento (desde el enlace de fila de un término). */
	public function do_one() {
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';
		check_admin_referer( 'wcsaid_one_' . $key );
		$it = $this->parse_key( $key );
		if ( ! $it || ! function_exists( 'as_schedule_single_action' ) ) {
			wp_die( __( 'Item not found.', 'ai-seo-autofill-demo' ) );
		}
		if ( ! current_user_can( 'term' === $it['kind'] ? 'edit_term' : 'edit_post', $it['id'] ) ) {
			wp_die( __( 'Insufficient permissions.', 'ai-seo-autofill-demo' ) );
		}
		$n = $this->queue_item( $this->norm_key( $key ), 0, 0 ) ? 1 : 0;
		wp_safe_redirect( add_query_arg( 'wcsaid_queued', $n, wp_get_referer() ? wp_get_referer() : admin_url() ) );
		exit;
	}

	public function list_notice() {
		if ( isset( $_GET['wcsaid_queued'] ) ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: number of items queued */
						__( 'AI SEO Autofill: %d items queued. They are processed in the background (about 7 per minute); reload the page in a few minutes to see the result on each item.', 'ai-seo-autofill-demo' ),
						(int) $_GET['wcsaid_queued']
					)
				)
			);
		}
	}

	public function do_test() {
		check_admin_referer( 'wcsaid_tools' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'Insufficient permissions.', 'ai-seo-autofill-demo' ) );
		}

		$scope = $this->clean_scope( wp_unslash( $_POST['scope'] ?? '' ) );
		$rows  = array();
		foreach ( $this->pending_ids( self::MAX_BATCH, false, $scope ) as $key ) {
			$it     = $this->parse_key( $key );
			$r      = $this->process( $key, false, true ); // dry run: no guarda nada.
			$rows[] = array( 'key' => $key, 'name' => $this->item_title( $it ), 'type' => $this->item_type_label( $it ), 'result' => $r );
		}
		set_transient( 'wcsaid_test_' . get_current_user_id(), $rows, 15 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( array( 'page' => 'wcsaid', 'tested' => 1 ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Pantalla de administración                                          */
	/* ------------------------------------------------------------------ */

	public function menu() {
		add_options_page( __( 'AI SEO Autofill (Demo)', 'ai-seo-autofill-demo' ), __( 'AI SEO Autofill (Demo)', 'ai-seo-autofill-demo' ), 'manage_options', 'wcsaid', array( $this, 'render' ) );
	}

	public function render() {
		$s       = $this->settings();
		$sp      = $this->seo_plugin();
		$groups  = $this->groups();
		$pending = 0;
		foreach ( $groups as $g ) {
			$pending += count( $g['pending'] );
		}
		$queued = $this->queue_count();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AI SEO Autofill', 'ai-seo-autofill-demo' ); ?> <small>(Demo)</small></h1>

			<div class="notice notice-info"><p>
				<?php
				echo wp_kses_post(
					sprintf(
						/* translators: 1: max items in total, 2: max per batch, 3: items used so far, 4: author website */
						__( '<strong>Demo version.</strong> It processes at most %1$d items in total (%2$d per batch); used so far: %3$d. It never overwrites existing texts and does not fill in items automatically on save. The full version has no limits and adds those features plus WP-CLI. Contact: <a href="%4$s" target="_blank" rel="noopener">mintuicion.com</a>.', 'ai-seo-autofill-demo' ),
						self::MAX_TOTAL,
						self::MAX_BATCH,
						$this->demo_used(),
						'https://mintuicion.com'
					)
				);
				?>
			</p></div>
			<?php if ( isset( $_GET['demo_limit'] ) ) : ?>
				<div class="notice notice-warning"><p><?php echo esc_html( sprintf( /* translators: %d: maximum number of items */ __( 'Demo limit reached: this demo version processes at most %d items in total.', 'ai-seo-autofill-demo' ), self::MAX_TOTAL ) ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! $this->api_key() ) : ?>
				<div class="notice notice-warning"><p><?php echo wp_kses_post( __( '<strong>The Gemini API key is missing.</strong> The plugin will not work until you set it up. See the <em>Help</em> section at the bottom of this page.', 'ai-seo-autofill-demo' ) ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! $sp ) : ?>
				<div class="notice notice-error"><p><?php echo wp_kses_post( __( '<strong>No supported SEO plugin was found.</strong> Install and activate Yoast SEO or Rank Math: the plugin needs one of them to store the generated texts.', 'ai-seo-autofill-demo' ) ); ?></p></div>
			<?php endif; ?>

			<?php if ( isset( $_GET['queued'] ) ) : ?>
				<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: %d: number of items */ __( '%d items scheduled. They are processed in the background (WooCommerce → Status → Scheduled Actions).', 'ai-seo-autofill-demo' ), (int) $_GET['queued'] ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( 'wcsaid' ); ?>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Google Gemini API key', 'ai-seo-autofill-demo' ); ?></th>
						<td>
							<?php if ( defined( 'WCSAID_API_KEY' ) && WCSAID_API_KEY ) : ?>
								<em><?php esc_html_e( 'Defined in wp-config.php (WCSAID_API_KEY).', 'ai-seo-autofill-demo' ); ?></em>
							<?php else : ?>
								<input type="password" name="<?php echo self::OPT; ?>[api_key]" class="regular-text" placeholder="<?php echo $s['api_key'] ? esc_attr__( '•••••••• (saved)', 'ai-seo-autofill-demo' ) : 'AIza...'; ?>" autocomplete="off">
								<p class="description"><?php echo wp_kses_post( __( 'Recommended: define <code>define(\'WCSAID_API_KEY\',\'AIza...\');</code> in wp-config.php.', 'ai-seo-autofill-demo' ) ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Model', 'ai-seo-autofill-demo' ); ?></th>
						<td><input type="text" name="<?php echo self::OPT; ?>[model]" value="<?php echo esc_attr( $s['model'] ); ?>" class="regular-text">
							<p class="description"><?php echo wp_kses_post( __( 'Default: <code>gemini-flash-lite-latest</code> (an alias that points to the current Flash-Lite). If you get a model error, use one listed as free on aistudio.google.com, e.g. <code>gemini-2.5-flash-lite</code>.', 'ai-seo-autofill-demo' ) ); ?></p></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Output language', 'ai-seo-autofill-demo' ); ?></th>
						<td><input type="text" name="<?php echo self::OPT; ?>[language]" value="<?php echo esc_attr( $s['language'] ); ?>" class="regular-text"></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Site context', 'ai-seo-autofill-demo' ); ?></th>
						<td>
							<textarea name="<?php echo self::OPT; ?>[context]" rows="3" class="large-text"><?php echo esc_textarea( $s['context'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Optional. E.g.: "Diving gear shop. Friendly, professional tone."', 'ai-seo-autofill-demo' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'SEO plugin', 'ai-seo-autofill-demo' ); ?></th>
						<td>
							<select name="<?php echo self::OPT; ?>[seo_plugin]">
								<option value="auto" <?php selected( $s['seo_plugin'], 'auto' ); ?>><?php esc_html_e( 'Automatic (detect the active one)', 'ai-seo-autofill-demo' ); ?></option>
								<option value="yoast" <?php selected( $s['seo_plugin'], 'yoast' ); ?>>Yoast SEO</option>
								<option value="rankmath" <?php selected( $s['seo_plugin'], 'rankmath' ); ?>>Rank Math</option>
							</select>
							<p class="description">
								<?php
								echo esc_html(
									$sp
										? sprintf( /* translators: %s: SEO plugin name */ __( 'Currently in use: %s.', 'ai-seo-autofill-demo' ), $this->seo_plugin_name( $sp ) )
										: __( 'No supported SEO plugin is active.', 'ai-seo-autofill-demo' )
								);
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Content types', 'ai-seo-autofill-demo' ); ?></th>
						<td>
							<?php foreach ( $this->valid_post_types() as $pt ) : ?>
								<?php $o = get_post_type_object( $pt ); ?>
								<label style="display:inline-block;margin-right:16px"><input type="checkbox" name="<?php echo self::OPT; ?>[post_types][]" value="<?php echo esc_attr( $pt ); ?>" <?php checked( in_array( $pt, $this->selected_post_types(), true ) ); ?>> <?php echo esc_html( $o ? $o->labels->name : $pt ); ?></label>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'Posts, pages, products and any other public content type. Only the ticked ones are filled in.', 'ai-seo-autofill-demo' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Taxonomies', 'ai-seo-autofill-demo' ); ?></th>
						<td>
							<?php foreach ( $this->valid_taxonomies() as $tax ) : ?>
								<?php $o = get_taxonomy( $tax ); ?>
								<label style="display:inline-block;margin-right:16px"><input type="checkbox" name="<?php echo self::OPT; ?>[taxonomies][]" value="<?php echo esc_attr( $tax ); ?>" <?php checked( in_array( $tax, $this->selected_taxonomies(), true ) ); ?>> <?php echo esc_html( $o ? $o->labels->name : $tax ); ?></label>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'Categories, tags, product categories and any other public taxonomy.', 'ai-seo-autofill-demo' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Social fields', 'ai-seo-autofill-demo' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo self::OPT; ?>[social]" value="1" <?php checked( $s['social'] ); ?>> <?php esc_html_e( 'Also fill in the social title, social description and social image (Facebook / X / WhatsApp)', 'ai-seo-autofill-demo' ); ?></label>
							<p class="description"><?php esc_html_e( 'The image is the featured image (for products, the main image; for categories, their thumbnail) or, if there is none, the first image found in the content.', 'ai-seo-autofill-demo' ); ?></p></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Breadcrumb title', 'ai-seo-autofill-demo' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo self::OPT; ?>[breadcrumb]" value="1" <?php checked( $s['breadcrumb'] ); ?>> <?php esc_html_e( 'Also fill in the breadcrumb title (the same as the page title)', 'ai-seo-autofill-demo' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Media library', 'ai-seo-autofill-demo' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo self::OPT; ?>[media]" value="1" <?php checked( $s['media'] ); ?>> <?php esc_html_e( 'Also fill in the title, alt text, caption and description of images (the AI looks at the image)', 'ai-seo-autofill-demo' ); ?></label>
							<p class="description"><?php esc_html_e( 'Images are filled in in batches and from the media library list (each one counts towards the demo limit). A reduced copy of each image is sent to Google Gemini; untick this if you do not want that.', 'ai-seo-autofill-demo' ); ?></p></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Existing content', 'ai-seo-autofill-demo' ); ?></h2>
			<table class="widefat striped" style="max-width:600px">
				<thead><tr><th><?php esc_html_e( 'Type', 'ai-seo-autofill-demo' ); ?></th><th><?php esc_html_e( 'Total', 'ai-seo-autofill-demo' ); ?></th><th><?php esc_html_e( 'With some empty field', 'ai-seo-autofill-demo' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $groups as $g ) : ?>
					<tr><td><?php echo esc_html( $g['label'] ); ?></td><td><?php echo (int) $g['total']; ?></td><td><?php echo (int) count( $g['pending'] ); ?></td></tr>
				<?php endforeach; ?>
				<?php if ( ! $groups ) : ?>
					<tr><td colspan="3"><?php esc_html_e( 'No content type or taxonomy is selected.', 'ai-seo-autofill-demo' ); ?></td></tr>
				<?php endif; ?>
				</tbody>
			</table>
			<p><?php echo wp_kses_post( sprintf( /* translators: 1: items with an empty field, 2: tasks in queue */ __( 'Items with some empty field: <strong>%1$d</strong> · Pending tasks in queue: <strong>%2$d</strong>', 'ai-seo-autofill-demo' ), (int) $pending, (int) $queued ) ); ?></p>
			<?php
			$b      = get_option( 'wcsaid_batch', array() );
			$st     = get_option( 'wcsaid_stats', array() );
			$total  = (int) ( $b['total'] ?? 0 );
			$done   = $total ? max( 0, $total - $queued ) : 0;
			$pct    = $total ? min( 100, (int) round( $done * 100 / $total ) ) : 0;
			$avg    = ! empty( $st['count'] ) ? $st['total_time'] / $st['count'] : 0;
			$eta    = $queued * 8; // 8 s entre elementos
			$eta_tx = $eta < 60 ? __( 'less than 1 min', 'ai-seo-autofill-demo' ) : ( $eta < 3600 ? round( $eta / 60 ) . ' min' : floor( $eta / 3600 ) . ' h ' . round( ( $eta % 3600 ) / 60 ) . ' min' );
			$last   = ! empty( $st['last_key'] ) ? $this->parse_key( $st['last_key'] ) : null;
			?>
			<div style="background:#fff;border:1px solid #c3c4c7;padding:12px 16px;max-width:900px;margin:12px 0">
				<strong><?php esc_html_e( 'Progress', 'ai-seo-autofill-demo' ); ?></strong><br>
				<?php if ( $queued > 0 && $total ) : ?>
					<div style="background:#dcdcde;height:14px;border-radius:7px;margin:8px 0;overflow:hidden"><div style="background:#2271b1;height:14px;width:<?php echo (int) $pct; ?>%"></div></div>
					<?php echo wp_kses_post( sprintf( /* translators: 1: processed, 2: total, 3: percent, 4: remaining, 5: estimated time */ __( '%1$d of %2$d processed (%3$d%%) · <strong>%4$d</strong> left · estimated time remaining: <strong>%5$s</strong>', 'ai-seo-autofill-demo' ), (int) min( $done, $total ), (int) $total, (int) $pct, (int) $queued, esc_html( $eta_tx ) ) ); ?>
					<br><span class="description"><?php esc_html_e( 'The page refreshes by itself every 30 seconds while there are tasks in the queue.', 'ai-seo-autofill-demo' ); ?></span>
				<?php elseif ( $queued > 0 ) : ?>
					<?php echo wp_kses_post( sprintf( /* translators: 1: tasks left, 2: estimated time */ __( '<strong>%1$d</strong> tasks left in the queue · estimated time remaining: <strong>%2$s</strong>', 'ai-seo-autofill-demo' ), (int) $queued, esc_html( $eta_tx ) ) ); ?>
				<?php elseif ( $total ) : ?>
					<?php echo esc_html( sprintf( /* translators: %d: number of items */ __( 'Last batch completed: %d items', 'ai-seo-autofill-demo' ), (int) $total ) ); ?><?php echo ! empty( $b['started'] ) ? ' ' . esc_html( sprintf( /* translators: %s: time difference, e.g. "5 mins" */ __( '(started %s ago)', 'ai-seo-autofill-demo' ), human_time_diff( $b['started'] ) ) ) : ''; ?>.
				<?php else : ?>
					<?php esc_html_e( 'No batch is currently running.', 'ai-seo-autofill-demo' ); ?>
				<?php endif; ?>
				<?php if ( $last ) : ?>
					<br><?php esc_html_e( 'Last item processed:', 'ai-seo-autofill-demo' ); ?> <a href="<?php echo esc_url( $this->item_link( $last ) ); ?>"><?php echo esc_html( $this->item_title( $last ) ); ?></a> <?php echo esc_html( sprintf( /* translators: %s: time difference, e.g. "5 mins" */ __( '%s ago', 'ai-seo-autofill-demo' ), human_time_diff( $st['last_at'] ) ) ); ?>
					<?php echo esc_html( sprintf( /* translators: 1: seconds of the last run, 2: average seconds, 3: total processed */ __( '· the AI took %1$s s (average %2$s s per item, %3$d processed in total).', 'ai-seo-autofill-demo' ), number_format_i18n( $st['last_secs'], 1 ), number_format_i18n( $avg, 1 ), (int) $st['count'] ) ); ?>
				<?php endif; ?>
			</div>
			<?php if ( $queued > 0 ) : ?>
				<script>setTimeout(function(){ location.reload(); }, 30000);</script>
			<?php endif; ?>

			<p class="description" style="max-width:900px">
				<?php echo wp_kses_post( __( '<strong>In batches:</strong> fills in only the empty fields of up to 3 items per batch (all content, or only one type or taxonomy), until the demo limit is reached.', 'ai-seo-autofill-demo' ) ); ?><br>
				<?php echo wp_kses_post( __( '<strong>Manual:</strong> in the list of posts, pages or products, tick the ones you want (up to 3) and in "Bulk actions" choose <em>Generate SEO with AI</em> (empty fields only). In the lists of categories, tags and other taxonomies, use the row link <em>Generate SEO with AI</em>.', 'ai-seo-autofill-demo' ) ); ?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:20px">
				<input type="hidden" name="action" value="wcsaid_test">
				<?php wp_nonce_field( 'wcsaid_tools' ); ?>
				<?php $this->scope_select( $groups ); ?>
				<?php submit_button( __( '1) Test with 3 items (saves nothing)', 'ai-seo-autofill-demo' ), 'secondary', 'submit', false ); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block" onsubmit="return confirm(<?php echo esc_attr( wp_json_encode( __( 'Schedule this batch of items?', 'ai-seo-autofill-demo' ) ) ); ?>);">
				<input type="hidden" name="action" value="wcsaid_bulk">
				<?php wp_nonce_field( 'wcsaid_tools' ); ?>
				<?php $this->scope_select( $groups ); ?>
				<label style="margin-right:10px"><?php esc_html_e( 'Number of items:', 'ai-seo-autofill-demo' ); ?> <input type="number" name="limit" min="1" max="<?php echo (int) self::MAX_BATCH; ?>" value="<?php echo (int) self::MAX_BATCH; ?>" style="width:80px"> <span class="description"><?php esc_html_e( '(max. 3 in this demo)', 'ai-seo-autofill-demo' ); ?></span></label>
				<?php submit_button( __( '2) Process in batches (empty fields only)', 'ai-seo-autofill-demo' ), 'primary', 'submit', false ); ?>
			</form>

			<?php
			if ( isset( $_GET['tested'] ) && ! get_transient( 'wcsaid_test_' . get_current_user_id() ) ) :
				?>
				<div class="notice notice-warning inline"><p><?php echo wp_kses_post( __( '<strong>The test found no items with empty fields.</strong> If you expected to see some, look at the counter above: if it says 0, the plugin sees all the SEO fields (keyword, SEO title, meta description and social fields) already filled in on every item. Open one and check whether your SEO plugin has those fields with written text or only as a grey suggestion.', 'ai-seo-autofill-demo' ) ); ?></p></div>
				<?php
			endif;

			$errs = array_reverse( get_option( 'wcsaid_errors', array() ), true );
			$errs = array_slice( $errs, 0, 10, true );
			if ( $errs ) :
				?>
				<h3 style="color:#b32d2e"><?php esc_html_e( 'Latest errors', 'ai-seo-autofill-demo' ); ?></h3>
				<table class="widefat striped" style="max-width:900px">
					<thead><tr><th><?php esc_html_e( 'Item', 'ai-seo-autofill-demo' ); ?></th><th><?php esc_html_e( 'Attempts', 'ai-seo-autofill-demo' ); ?></th><th><?php esc_html_e( 'Error', 'ai-seo-autofill-demo' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $errs as $ekey => $e ) : ?>
						<?php $eit = $this->parse_key( $ekey ); ?>
						<?php if ( ! $eit ) { continue; } ?>
						<tr>
							<td><a href="<?php echo esc_url( $this->item_link( $eit ) ); ?>"><?php echo esc_html( $this->item_title( $eit ) ); ?></a></td>
							<td><?php echo (int) $e['tries']; ?>/5</td>
							<td><?php echo esc_html( $e['msg'] ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description"><?php esc_html_e( 'Errors are cleared automatically when the item is processed successfully. If you see an API key or model error, fix it in the settings and run the item again.', 'ai-seo-autofill-demo' ); ?></p>
				<?php
			endif;

			$rows = get_transient( 'wcsaid_test_' . get_current_user_id() );
			if ( $rows && isset( $_GET['tested'] ) ) :
				?>
				<h3><?php esc_html_e( 'Test result', 'ai-seo-autofill-demo' ); ?></h3>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Item', 'ai-seo-autofill-demo' ); ?></th><th><?php esc_html_e( 'Keyword', 'ai-seo-autofill-demo' ); ?></th><th><?php esc_html_e( 'SEO title', 'ai-seo-autofill-demo' ); ?></th><th><?php esc_html_e( 'Meta description', 'ai-seo-autofill-demo' ); ?></th><th><?php esc_html_e( 'Social', 'ai-seo-autofill-demo' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $rows as $r ) : ?>
						<?php $rit = $this->parse_key( $r['key'] ); ?>
						<tr>
							<td><a href="<?php echo esc_url( $this->item_link( $rit ) ); ?>"><?php echo esc_html( $r['name'] ); ?></a><br><small><?php echo esc_html( $r['type'] ); ?></small></td>
							<?php if ( is_wp_error( $r['result'] ) ) : ?>
								<td colspan="4" style="color:#b32d2e"><?php echo esc_html( $r['result']->get_error_message() ); ?></td>
							<?php elseif ( ! empty( $r['result']['media'] ) ) : ?>
								<td colspan="4">
									<?php if ( ! empty( $r['result']['thumb'] ) ) : ?>
										<img src="<?php echo esc_url( $r['result']['thumb'] ); ?>" alt="" style="max-width:80px;height:auto;float:left;margin-right:10px">
									<?php endif; ?>
									<strong><?php esc_html_e( 'Alt text', 'ai-seo-autofill-demo' ); ?>:</strong> <?php echo esc_html( $r['result']['alt'] ?? '' ); ?><br>
									<strong><?php esc_html_e( 'Title', 'ai-seo-autofill-demo' ); ?>:</strong> <?php echo esc_html( $r['result']['title'] ?? '' ); ?><br>
									<strong><?php esc_html_e( 'Caption', 'ai-seo-autofill-demo' ); ?>:</strong> <?php echo esc_html( $r['result']['caption'] ?? '' ); ?><br>
									<strong><?php esc_html_e( 'Description', 'ai-seo-autofill-demo' ); ?>:</strong> <?php echo esc_html( $r['result']['description'] ?? '' ); ?>
								</td>
							<?php else : ?>
								<td><?php echo esc_html( $r['result']['keyword'] ?? '' ); ?><?php if ( ! empty( $r['result']['secondary'] ) ) : ?><br><small>+ <?php echo esc_html( implode( ', ', $r['result']['secondary'] ) ); ?></small><?php endif; ?></td>
								<td><?php echo esc_html( $r['result']['seo_title'] ?? '' ); ?> <small>(<?php echo mb_strlen( $r['result']['seo_title'] ?? '' ); ?>)</small></td>
								<td><?php echo esc_html( $r['result']['meta_description'] ?? '' ); ?> <small>(<?php echo mb_strlen( $r['result']['meta_description'] ?? '' ); ?>)</small></td>
								<td>
									<?php if ( ! empty( $r['result']['social_title'] ) ) : ?>
										<strong><?php echo esc_html( $r['result']['social_title'] ); ?></strong><br><?php echo esc_html( $r['result']['social_description'] ?? '' ); ?><br>
									<?php endif; ?>
									<?php if ( ! empty( $r['result']['social_image_url'] ) ) : ?>
										<img src="<?php echo esc_url( $r['result']['social_image_url'] ); ?>" alt="" style="max-width:80px;height:auto;margin-top:4px">
									<?php elseif ( ! empty( $r['result']['social_title'] ) ) : ?>
										<small><?php esc_html_e( '(no image found)', 'ai-seo-autofill-demo' ); ?></small>
									<?php endif; ?>
								</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
			<hr>
			<h2><?php esc_html_e( 'Help and troubleshooting', 'ai-seo-autofill-demo' ); ?></h2>
			<style>
				.wcsaid-help details{background:#fff;border:1px solid #c3c4c7;padding:10px 14px;margin:0 0 8px;max-width:900px}
				.wcsaid-help summary{cursor:pointer;font-weight:600}
				.wcsaid-help code{background:#f0f0f1;padding:1px 5px}
				.wcsaid-help pre{background:#f6f7f7;padding:10px;overflow:auto}
			</style>
			<div class="wcsaid-help">

				<details>
					<summary><?php esc_html_e( '1. How to get the Gemini API key (free)', 'ai-seo-autofill-demo' ); ?></summary>
					<ol>
						<li><?php echo wp_kses_post( __( 'Go to <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a> with your Google account (or to <a href="https://aistudio.google.com" target="_blank" rel="noopener">aistudio.google.com</a>).', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( 'Google\'s interface changes often and there may be no visible "Get API key" button. If so, look at the bottom left for the <strong>key icon</strong> (next to the bell, the gear and the magnifying glass), or in the left menu expand <strong>Dashboard → API keys</strong>.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( 'Click <strong>Create API key</strong>. If it asks for a project, choose an existing one or <strong>"Create API key in new project"</strong>.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( 'Copy the key (it starts with <code>AIza...</code>). The free tier does not ask for a card.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( 'Paste it in the "API key" field above and save, or (safer) add this line to <code>wp-config.php</code>, before "That\'s all, stop editing!":', 'ai-seo-autofill-demo' ) ); ?>
<pre>define('WCSAID_API_KEY', 'AIza...');</pre>
						<?php echo wp_kses_post( __( 'If it is defined in <code>wp-config.php</code>, it takes priority over the one saved on this screen.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( 'Check that it works with the <strong>"Test with 3 items"</strong> button.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php esc_html_e( 'If the key leaks, delete it in AI Studio and create a new one.', 'ai-seo-autofill-demo' ); ?></li>
					</ol>
				</details>

				<details>
					<summary><?php esc_html_e( '2. How the plugin works', 'ai-seo-autofill-demo' ); ?></summary>
					<ul>
						<li><?php echo wp_kses_post( __( '<strong>Content without SEO:</strong> for the posts, pages, products, categories or tags you select or process in a batch, a background task (Action Scheduler) generates the focus keyword, SEO title and meta description with AI. <strong>It never overwrites fields that already have text.</strong>', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Keyword:</strong> 2-4 words taken from the title or name. <strong>SEO title:</strong> max. 60 characters. <strong>Meta description:</strong> 120-150 characters, a summary of the description or content.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( 'If the AI fails, it retries up to 5 times with increasing waits. The last error of each item is shown in the "Latest errors" table on this screen.', 'ai-seo-autofill-demo' ) ); ?></li>
					</ul>
				</details>

				<details>
					<summary><?php esc_html_e( '3. How to process the content you already had (in batches or manually)', 'ai-seo-autofill-demo' ); ?></summary>
					<ol>
						<li><?php echo wp_kses_post( __( '<strong>Test:</strong> click "Test with 3 items". It shows the result without saving anything. Check that you like the texts.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>In batches (empty fields only):</strong> choose the content (everything, or only one type or taxonomy), enter the number (up to 3 in this demo) and click "Process in batches". It only fills in empty fields and never touches what is already written. When it finishes, you can launch another batch while the demo limit allows it.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Manual (posts, pages, products...):</strong> go to the list (for example <em>Pages → All Pages</em> or <em>Products → All Products</em>), tick the ones you want and in "Bulk actions" choose:', 'ai-seo-autofill-demo' ) ); ?>
							<ul style="list-style:disc;margin-left:20px">
								<li><?php echo wp_kses_post( __( '<em>Generate SEO with AI (empty fields only)</em>: respects what is already written.', 'ai-seo-autofill-demo' ) ); ?></li>
							</ul>
							<?php esc_html_e( 'For a single post, page or product, tick only that one.', 'ai-seo-autofill-demo' ); ?>
						</li>
						<li><?php echo wp_kses_post( __( 'Follow the progress in <strong>WooCommerce → Status → Scheduled Actions</strong> (search for <code>wcsaid_process_item</code>) or in the "Progress" panel on this screen (bar, estimated time remaining, last item processed and average AI time; it refreshes by itself every 30 s). About 7 per minute are processed.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php esc_html_e( 'If you have an item\'s edit page open while it is being processed, reload it before saving; otherwise you could save over it with the empty fields you saw.', 'ai-seo-autofill-demo' ); ?></li>
					</ol>
				</details>

				<details>
					<summary><?php esc_html_e( '4. Common errors', 'ai-seo-autofill-demo' ); ?></summary>
					<ul>
						<li><?php echo wp_kses_post( __( '<strong>I launched "Generate SEO with AI" and nothing happened</strong>: (1) look at the "Latest errors" table above; (2) remember the queue takes a while: wait 1-2 minutes and reload; (3) check WooCommerce → Status → Scheduled Actions (or Tools → Scheduled Actions), "Pending" tab (if it is still there, WP-Cron is not working; click "Run"); (4) if all the SEO fields already had text, the "empty fields only" option does nothing for that item.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>"The API key is missing"</strong>: no key is configured. See point 1.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Error 400 / 403 "API key not valid"</strong>: the key was copied wrongly, deleted or restricted. Create a new one in AI Studio.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Error 404 / "model not found"</strong>: Google has changed or retired the model. Type in the "Model" field one that is available on the free tier according to AI Studio (for example <code>gemini-2.5-flash-lite</code> or <code>gemini-flash-lite-latest</code>).', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Error 429</strong>: you have exceeded the free tier\'s per-minute or per-day limit. The plugin retries by itself; if it is the daily limit, wait until the next day.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>"The AI did not return valid JSON" / "empty fields"</strong>: an occasional AI failure; it is retried automatically. If it always happens, try another model.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>The queue does not move</strong>: tasks depend on WP-Cron. Check that you do not have <code>DISABLE_WP_CRON</code> enabled without a real server cron, and that WooCommerce is active. You can force it from Scheduled Actions → "Run".', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>The texts are saved but do not show on the website</strong>: clear the site cache (and, with Yoast, run <code>wp yoast index --reindex</code>).', 'ai-seo-autofill-demo' ) ); ?></li>
					</ul>
				</details>

				<details>
					<summary><?php esc_html_e( '5. Free-tier limits and privacy', 'ai-seo-autofill-demo' ); ?></summary>
					<ul>
						<li><?php esc_html_e( 'Gemini\'s free tier has per-minute and per-day request limits that depend on the model and your project. Check them in AI Studio (usage limits screen).', 'ai-seo-autofill-demo' ); ?></li>
						<li><?php esc_html_e( 'According to Google\'s terms, on the free tier the content you send may be used to improve their products, and there may be commercial-use restrictions. Review the Gemini API terms before using it at scale. If you prefer to avoid this, you can enable billing in Google Cloud (the cost per item is minimal).', 'ai-seo-autofill-demo' ); ?></li>
					</ul>
				</details>


				<details>
					<summary><?php esc_html_e( '6. Supported content and SEO plugins', 'ai-seo-autofill-demo' ); ?></summary>
					<ul>
						<li><?php echo wp_kses_post( __( '<strong>Social fields:</strong> social title, social description and social image (Open Graph, used by Facebook, WhatsApp, LinkedIn...). The image is the featured image (in products, the main image or the first one in the gallery); if there is none, the first image found in the content; in categories, their thumbnail or the image of their first item. X (Twitter) normally reuses these values. You can switch them off in the settings.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>SEO plugins:</strong> Yoast SEO and Rank Math. With "Automatic" the plugin detects the active one (if both are active, Yoast is used unless you choose Rank Math in the settings). The texts are saved in that plugin\'s own fields, so they show up in its editor and on the website as usual.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Content:</strong> posts, pages, WooCommerce products and any other public content type (tick them in "Content types"). The AI uses the title, the excerpt or the content and the categories.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Categories, tags and other taxonomies:</strong> including product categories and tags. The AI uses the name, the description, the parent category and the titles of some of the items it contains. In their lists you will find the row link "Generate SEO with AI".', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>X (Twitter):</strong> with Yoast, the X title, description and image are filled in with the same values as Facebook; with Rank Math, X is set to use the Facebook data.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Secondary keywords (Rank Math):</strong> besides the focus keyword, 2-3 related keywords are added (Rank Math keeps them in the same field, separated by commas). Yoast SEO has no such field.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>Breadcrumb title:</strong> filled in with the same title as the page (or the name of the category or tag).', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php esc_html_e( 'If you change the SEO plugin, the fields already written in the other one are not copied: the plugin works with whichever is selected.', 'ai-seo-autofill-demo' ); ?></li>
					</ul>
				</details>


				<details>
					<summary><?php esc_html_e( '7. Media library (images)', 'ai-seo-autofill-demo' ); ?></summary>
					<ul>
						<li><?php echo wp_kses_post( __( '<strong>What it fills in:</strong> for each image, the alt text, title, caption and description. The title is only replaced if it is empty or is just the file name.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>How:</strong> a reduced copy of the image (JPEG, PNG or WebP up to 3.5 MB) is sent to Google Gemini, which describes what it sees. Other formats are described from the file name and the place where the image is used. If you do not want images to be sent, untick "Media library" in the settings.', 'ai-seo-autofill-demo' ) ); ?></li>
						<li><?php echo wp_kses_post( __( '<strong>When:</strong> in batches from this screen (choose "Media library (images)" in the content selector) and from <em>Media → Library</em> in list view, with the bulk action. It works even if no SEO plugin is active.', 'ai-seo-autofill-demo' ) ); ?></li>
					</ul>
				</details>

			</div>
		</div>
		<?php
	}

	/** Desplegable "Contenido": todo lo seleccionado o un solo tipo/taxonomía. */
	private function scope_select( $groups ) {
		?>
		<label style="margin-right:10px"><?php esc_html_e( 'Content:', 'ai-seo-autofill-demo' ); ?>
			<select name="scope">
				<option value=""><?php esc_html_e( 'All selected content', 'ai-seo-autofill-demo' ); ?></option>
				<?php foreach ( $groups as $g ) : ?>
					<option value="<?php echo esc_attr( $g['scope'] ); ?>"><?php echo esc_html( $g['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php
	}
}

WCSAID::instance();

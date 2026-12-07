<?php
use Carbon_Fields\Carbon_Fields;

add_action('after_setup_theme', function() {
    Carbon_Fields::boot();

    add_theme_support('post-thumbnails');
    add_theme_support('title-tag');
    
    register_nav_menus([
        'primary' => 'Menú Principal'
    ]);
});

// Encolar scripts y estilos
add_action('wp_enqueue_scripts', function() {
    wp_enqueue_style('abc-style', get_template_directory_uri() . '/style.css', array(), wp_get_theme()->get('Version'));
    
    wp_enqueue_script('abc-contact-form', get_template_directory_uri() . '/assets/js/contact-form.js', array(), '1.0.0', true);
    
    // Pasar variables al script JS
    wp_localize_script('abc-contact-form', 'abcContactConfig', array(
        'turnstileSiteKey' => defined('TURNSTILE_SITE_KEY') ? TURNSTILE_SITE_KEY : ''
    ));
});

add_filter('timber/context', function ($context) {
    $context['turnstile_site_key'] = defined('TURNSTILE_SITE_KEY') ? TURNSTILE_SITE_KEY : '';
    $context['promo'] = abc_promo_context();
    // Menú «Cursos» del navbar: todos los cursos publicados, en el mismo orden que la portada.
    $context['cursos_menu'] = Timber::get_posts([
        'post_type'      => 'courses',
        'posts_per_page' => -1,
        'orderby'        => ['menu_order' => 'ASC', 'title' => 'ASC'],
    ]);
    return $context;
});
/**
 * Pop-up promocional (Opciones de la Escuela). Devuelve null si está apagado, incompleto
 * o si estamos en la página del curso al que enlaza.
 */
function abc_promo_context()
{
    if (!function_exists('carbon_get_theme_option') || !carbon_get_theme_option('abc_promo_activa')) {
        return null;
    }
    $movil = carbon_get_theme_option('abc_promo_img_movil');
    $escritorio = carbon_get_theme_option('abc_promo_img_escritorio');
    $curso = carbon_get_theme_option('abc_promo_curso');
    $curso_id = !empty($curso[0]['id']) ? (int) $curso[0]['id'] : 0;
    if (!$movil && !$escritorio) {
        return null;
    }
    if ($curso_id && is_singular('courses') && get_queried_object_id() === $curso_id) {
        return null;
    }
    return array(
        'movil'      => $movil ?: $escritorio,
        'escritorio' => $escritorio ?: $movil,
        'url'        => $curso_id && get_post_status($curso_id) === 'publish' ? get_permalink($curso_id) : '',
        'clave'      => carbon_get_theme_option('abc_promo_clave') ?: 'promo',
        'alt'        => carbon_get_theme_option('abc_promo_alt') ?: ($curso_id ? get_the_title($curso_id) : 'Promoción'),
    );
}

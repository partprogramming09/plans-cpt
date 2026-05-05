<?php
/**
 * Plugin Name: Plans CPT
 * Description: Registra el CPT "plan" con campos de plan comercial, REST/WPGraphQL y compatibilidad con Polylang.
 * Version: 1.0.0
 * Author: SW
 * License: GPL2+
 */

if (!defined('ABSPATH')) {
    exit;
}

const PLANS_CPT_META_SUBTITLE = '_plan_subtitle';
const PLANS_CPT_META_USERS_MAX = '_plan_users_max';
const PLANS_CPT_META_FEATURES = '_plan_features';
const PLANS_CPT_META_BUTTON_LABEL = '_plan_button_label';
const PLANS_CPT_META_BUTTON_URL = '_plan_button_url';

/**
 * Registra el CPT de planes.
 */
function plans_cpt_register_post_type()
{
    $labels = array(
        'name'               => 'Planes',
        'singular_name'      => 'Plan',
        'menu_name'          => 'Planes',
        'add_new'            => 'Anadir nuevo',
        'add_new_item'       => 'Anadir nuevo plan',
        'edit_item'          => 'Editar plan',
        'new_item'           => 'Nuevo plan',
        'view_item'          => 'Ver plan',
        'all_items'          => 'Todos los planes',
        'search_items'       => 'Buscar planes',
        'not_found'          => 'No se encontraron planes',
        'not_found_in_trash' => 'No hay planes en la papelera',
    );

    $args = array(
        'labels'              => $labels,
        'public'              => true,
        'has_archive'         => false,
        'show_in_rest'        => true,
        'show_in_graphql'     => true,
        'graphql_single_name' => 'Plan',
        'graphql_plural_name' => 'Planes',
        'menu_icon'           => 'dashicons-money-alt',
        'supports'            => array('title', 'thumbnail', 'excerpt'),
        'rewrite'             => array('slug' => 'planes'),
        'menu_position'       => 22,
    );

    register_post_type('plan', $args);
}
add_action('init', 'plans_cpt_register_post_type');

/**
 * Flush rewrite rules al activar/desactivar.
 */
function plans_cpt_activate()
{
    plans_cpt_register_post_type();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'plans_cpt_activate');

function plans_cpt_deactivate()
{
    flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'plans_cpt_deactivate');

/**
 * Meta box principal de datos del plan.
 */
function plans_cpt_add_meta_box()
{
    add_meta_box(
        'plans_cpt_data',
        'Datos del plan',
        'plans_cpt_render_meta_box',
        'plan',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'plans_cpt_add_meta_box');

function plans_cpt_render_meta_box($post)
{
    wp_nonce_field('plans_cpt_save_meta', 'plans_cpt_meta_nonce');

    $subtitle = get_post_meta($post->ID, PLANS_CPT_META_SUBTITLE, true);
    $subtitle = is_string($subtitle) ? $subtitle : '';

    $users_max = get_post_meta($post->ID, PLANS_CPT_META_USERS_MAX, true);
    $users_max = is_string($users_max) ? $users_max : '';

    $features = get_post_meta($post->ID, PLANS_CPT_META_FEATURES, true);
    if (is_array($features)) {
        $features_text = implode("\n", array_map('strval', $features));
    } else {
        $features_text = '';
    }

    $button_label = get_post_meta($post->ID, PLANS_CPT_META_BUTTON_LABEL, true);
    $button_label = is_string($button_label) && $button_label !== '' ? $button_label : 'PREGUNTAR POR ESTE PLAN';

    $button_url = get_post_meta($post->ID, PLANS_CPT_META_BUTTON_URL, true);
    $button_url = is_string($button_url) ? $button_url : '';
    ?>
    <p>
        <label for="plans_cpt_subtitle"><strong>Subtitulo</strong></label><br />
        <input
            type="text"
            id="plans_cpt_subtitle"
            name="plans_cpt_subtitle"
            value="<?php echo esc_attr($subtitle); ?>"
            placeholder="Tarifa especial para empresas que requieren"
            style="width:100%;margin-top:6px;"
        />
    </p>
    <p>
        <label for="plans_cpt_users_max"><strong>usuarios</strong></label><br />
        <input
            type="text"
            id="plans_cpt_users_max"
            name="plans_cpt_users_max"
            value="<?php echo esc_attr($users_max); ?>"
            placeholder="HASTA 10 USUARIOS"
            style="width:100%;margin-top:6px;"
        />
        <span style="margin-left:8px;color:#666;">Puedes escribirlo libre, por ejemplo: HASTA 15 USUARIOS</span>
    </p>
    <p>
        <label for="plans_cpt_features"><strong>Beneficios (uno por linea)</strong></label><br />
        <textarea
            id="plans_cpt_features"
            name="plans_cpt_features"
            rows="7"
            style="width:100%;margin-top:6px;"
            placeholder="Soporte incluido&#10;Acceso a todas las funcionalidades del software"
        ><?php echo esc_textarea($features_text); ?></textarea>
    </p>
    <p>
        <label for="plans_cpt_button_label"><strong>Texto del boton</strong></label><br />
        <input
            type="text"
            id="plans_cpt_button_label"
            name="plans_cpt_button_label"
            value="<?php echo esc_attr($button_label); ?>"
            placeholder="PREGUNTAR POR ESTE PLAN"
            style="width:100%;margin-top:6px;"
        />
    </p>
    <p>
        <label for="plans_cpt_button_url"><strong>URL del boton</strong></label><br />
        <input
            type="url"
            id="plans_cpt_button_url"
            name="plans_cpt_button_url"
            value="<?php echo esc_attr($button_url); ?>"
            placeholder="https://ejemplo.com/contacto"
            style="width:100%;margin-top:6px;"
        />
    </p>
    <?php
}

/**
 * Convierte el textarea de beneficios en array limpio.
 */
function plans_cpt_parse_features_from_text($raw_features)
{
    $features = preg_split('/\r\n|\r|\n/', (string) $raw_features);
    if (!is_array($features)) {
        return array();
    }

    $clean = array();
    foreach ($features as $feature) {
        $value = trim(sanitize_text_field($feature));
        if ($value !== '') {
            $clean[] = $value;
        }
    }

    return $clean;
}

/**
 * Guardado seguro de metadatos del plan.
 */
function plans_cpt_save_meta($post_id, $post, $update)
{
    if (
        !isset($_POST['plans_cpt_meta_nonce']) ||
        !wp_verify_nonce($_POST['plans_cpt_meta_nonce'], 'plans_cpt_save_meta')
    ) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $subtitle = isset($_POST['plans_cpt_subtitle'])
        ? sanitize_text_field(wp_unslash($_POST['plans_cpt_subtitle']))
        : '';
    if ($subtitle !== '') {
        update_post_meta($post_id, PLANS_CPT_META_SUBTITLE, $subtitle);
    } else {
        delete_post_meta($post_id, PLANS_CPT_META_SUBTITLE);
    }

    $users_max = isset($_POST['plans_cpt_users_max'])
        ? sanitize_text_field(wp_unslash($_POST['plans_cpt_users_max']))
        : '';
    if ($users_max !== '') {
        update_post_meta($post_id, PLANS_CPT_META_USERS_MAX, $users_max);
    } else {
        delete_post_meta($post_id, PLANS_CPT_META_USERS_MAX);
    }

    $features_raw = isset($_POST['plans_cpt_features'])
        ? wp_unslash($_POST['plans_cpt_features'])
        : '';
    $features = plans_cpt_parse_features_from_text($features_raw);
    if (!empty($features)) {
        update_post_meta($post_id, PLANS_CPT_META_FEATURES, $features);
    } else {
        delete_post_meta($post_id, PLANS_CPT_META_FEATURES);
    }

    $button_label = isset($_POST['plans_cpt_button_label'])
        ? sanitize_text_field(wp_unslash($_POST['plans_cpt_button_label']))
        : '';
    if ($button_label === '') {
        $button_label = 'PREGUNTAR POR ESTE PLAN';
    }
    update_post_meta($post_id, PLANS_CPT_META_BUTTON_LABEL, $button_label);

    $button_url_raw = isset($_POST['plans_cpt_button_url'])
        ? trim((string) wp_unslash($_POST['plans_cpt_button_url']))
        : '';
    if ($button_url_raw !== '' && !preg_match('#^https?://#i', $button_url_raw)) {
        $button_url_raw = 'https://' . $button_url_raw;
    }
    $button_url = esc_url_raw($button_url_raw);
    if ($button_url !== '') {
        update_post_meta($post_id, PLANS_CPT_META_BUTTON_URL, $button_url);
    } else {
        delete_post_meta($post_id, PLANS_CPT_META_BUTTON_URL);
    }
}
add_action('save_post_plan', 'plans_cpt_save_meta', 10, 3);

/**
 * Expone campos personalizados por REST API.
 */
function plans_cpt_register_rest_fields()
{
    register_rest_field(
        'plan',
        'subtitle',
        array(
            'get_callback'    => function ($post_arr) {
                $value = get_post_meta((int) $post_arr['id'], PLANS_CPT_META_SUBTITLE, true);
                return is_string($value) ? $value : '';
            },
            'update_callback' => function ($value, $post_obj) {
                $subtitle = is_string($value) ? sanitize_text_field($value) : '';
                if ($subtitle === '') {
                    delete_post_meta($post_obj->ID, PLANS_CPT_META_SUBTITLE);
                    return true;
                }
                return (bool) update_post_meta($post_obj->ID, PLANS_CPT_META_SUBTITLE, $subtitle);
            },
            'schema'          => array(
                'description' => 'Subtitulo del plan.',
                'type'        => 'string',
                'context'     => array('view', 'edit'),
            ),
        )
    );

    register_rest_field(
        'plan',
        'users_max',
        array(
            'get_callback'    => function ($post_arr) {
                $value = get_post_meta((int) $post_arr['id'], PLANS_CPT_META_USERS_MAX, true);
                return is_string($value) ? $value : '';
            },
            'update_callback' => function ($value, $post_obj) {
                $users_max = is_string($value) ? sanitize_text_field($value) : '';
                if ($users_max === '') {
                    delete_post_meta($post_obj->ID, PLANS_CPT_META_USERS_MAX);
                    return true;
                }
                return (bool) update_post_meta($post_obj->ID, PLANS_CPT_META_USERS_MAX, $users_max);
            },
            'schema'          => array(
                'description' => 'Texto libre para capacidad de usuarios del plan.',
                'type'        => 'string',
                'context'     => array('view', 'edit'),
            ),
        )
    );

    register_rest_field(
        'plan',
        'features',
        array(
            'get_callback'    => function ($post_arr) {
                $value = get_post_meta((int) $post_arr['id'], PLANS_CPT_META_FEATURES, true);
                return is_array($value) ? array_values(array_map('strval', $value)) : array();
            },
            'update_callback' => function ($value, $post_obj) {
                if (is_array($value)) {
                    $clean = array();
                    foreach ($value as $item) {
                        $feature = sanitize_text_field((string) $item);
                        if ($feature !== '') {
                            $clean[] = $feature;
                        }
                    }
                    if (!empty($clean)) {
                        return (bool) update_post_meta($post_obj->ID, PLANS_CPT_META_FEATURES, $clean);
                    }
                }
                delete_post_meta($post_obj->ID, PLANS_CPT_META_FEATURES);
                return true;
            },
            'schema'          => array(
                'description' => 'Lista de beneficios del plan.',
                'type'        => 'array',
                'items'       => array(
                    'type' => 'string',
                ),
                'context'     => array('view', 'edit'),
            ),
        )
    );

    register_rest_field(
        'plan',
        'button_label',
        array(
            'get_callback'    => function ($post_arr) {
                $value = get_post_meta((int) $post_arr['id'], PLANS_CPT_META_BUTTON_LABEL, true);
                return is_string($value) && $value !== '' ? $value : 'PREGUNTAR POR ESTE PLAN';
            },
            'update_callback' => function ($value, $post_obj) {
                $label = is_string($value) ? sanitize_text_field($value) : '';
                if ($label === '') {
                    $label = 'PREGUNTAR POR ESTE PLAN';
                }
                return (bool) update_post_meta($post_obj->ID, PLANS_CPT_META_BUTTON_LABEL, $label);
            },
            'schema'          => array(
                'description' => 'Texto del boton del plan.',
                'type'        => 'string',
                'context'     => array('view', 'edit'),
            ),
        )
    );

    register_rest_field(
        'plan',
        'button_url',
        array(
            'get_callback'    => function ($post_arr) {
                $value = get_post_meta((int) $post_arr['id'], PLANS_CPT_META_BUTTON_URL, true);
                return is_string($value) ? $value : '';
            },
            'update_callback' => function ($value, $post_obj) {
                $url_raw = is_string($value) ? trim($value) : '';
                if ($url_raw !== '' && !preg_match('#^https?://#i', $url_raw)) {
                    $url_raw = 'https://' . $url_raw;
                }
                $url = esc_url_raw($url_raw);
                if ($url === '') {
                    delete_post_meta($post_obj->ID, PLANS_CPT_META_BUTTON_URL);
                    return true;
                }
                return (bool) update_post_meta($post_obj->ID, PLANS_CPT_META_BUTTON_URL, $url);
            },
            'schema'          => array(
                'description' => 'URL del boton del plan.',
                'type'        => 'string',
                'format'      => 'uri',
                'context'     => array('view', 'edit'),
            ),
        )
    );
}
add_action('rest_api_init', 'plans_cpt_register_rest_fields');

/**
 * Expone campos personalizados por WPGraphQL.
 */
function plans_cpt_register_graphql_fields()
{
    if (!function_exists('register_graphql_field')) {
        return;
    }

    register_graphql_field(
        'Plan',
        'subtitle',
        array(
            'type'        => 'String',
            'description' => 'Subtitulo del plan.',
            'resolve'     => function ($post) {
                $post_id = isset($post->ID) ? (int) $post->ID : 0;
                $value = get_post_meta($post_id, PLANS_CPT_META_SUBTITLE, true);
                return is_string($value) ? $value : '';
            },
        )
    );

    register_graphql_field(
        'Plan',
        'usersMax',
        array(
            'type'        => 'String',
            'description' => 'Texto libre para capacidad de usuarios del plan.',
            'resolve'     => function ($post) {
                $post_id = isset($post->ID) ? (int) $post->ID : 0;
                $value = get_post_meta($post_id, PLANS_CPT_META_USERS_MAX, true);
                return is_string($value) ? $value : '';
            },
        )
    );

    register_graphql_field(
        'Plan',
        'features',
        array(
            'type'        => array('list_of' => 'String'),
            'description' => 'Lista de beneficios del plan.',
            'resolve'     => function ($post) {
                $post_id = isset($post->ID) ? (int) $post->ID : 0;
                $value = get_post_meta($post_id, PLANS_CPT_META_FEATURES, true);
                return is_array($value) ? array_values(array_map('strval', $value)) : array();
            },
        )
    );

    register_graphql_field(
        'Plan',
        'buttonLabel',
        array(
            'type'        => 'String',
            'description' => 'Texto del boton del plan.',
            'resolve'     => function ($post) {
                $post_id = isset($post->ID) ? (int) $post->ID : 0;
                $value = get_post_meta($post_id, PLANS_CPT_META_BUTTON_LABEL, true);
                return is_string($value) && $value !== '' ? $value : 'PREGUNTAR POR ESTE PLAN';
            },
        )
    );

    register_graphql_field(
        'Plan',
        'buttonUrl',
        array(
            'type'        => 'String',
            'description' => 'URL del boton del plan.',
            'resolve'     => function ($post) {
                $post_id = isset($post->ID) ? (int) $post->ID : 0;
                $value = get_post_meta($post_id, PLANS_CPT_META_BUTTON_URL, true);
                return is_string($value) ? $value : '';
            },
        )
    );
}
add_action('graphql_register_types', 'plans_cpt_register_graphql_fields');

/**
 * Polylang: marcar CPT traducible.
 */
function plans_cpt_polylang_register_post_type($post_types, $is_settings)
{
    if ($is_settings) {
        $post_types['plan'] = 'plan';
    } else {
        $post_types[] = 'plan';
    }

    return $post_types;
}
add_filter('pll_get_post_types', 'plans_cpt_polylang_register_post_type', 10, 2);

/**
 * Polylang: asigna idioma por defecto al guardar si falta.
 */
function plans_cpt_polylang_set_default_language_on_save($post_id, $post, $update)
{
    if (!function_exists('pll_get_post_language') || !function_exists('pll_set_post_language') || !function_exists('pll_default_language')) {
        return;
    }

    $current_lang = pll_get_post_language($post_id, 'slug');
    if (!empty($current_lang)) {
        return;
    }

    $default_lang = pll_default_language('slug');
    if (!empty($default_lang)) {
        pll_set_post_language($post_id, $default_lang);
    }
}
add_action('save_post_plan', 'plans_cpt_polylang_set_default_language_on_save', 20, 3);


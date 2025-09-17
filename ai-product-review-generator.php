<?php
/**
 * Plugin Name: AI Product Review Generator
 * Plugin URI: https://yourwebsite.com/ai-product-review-generator
 * Description: Generate product reviews using ChatGPT or Gemini AI based on user input and product descriptions. Switch between platforms with ease!
 * Version: 1.1.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ai-product-review-generator
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AI_PRG_VERSION', '1.0.0');
define('AI_PRG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AI_PRG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AI_PRG_PLUGIN_FILE', __FILE__);

/**
 * Main AI Product Review Generator Class
 */
class AI_Product_Review_Generator {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_ajax_generate_ai_review', array($this, 'handle_generate_review'));
        add_action('wp_ajax_nopriv_generate_ai_review', array($this, 'handle_generate_review'));
        add_action('wp_ajax_submit_ai_review', array($this, 'handle_submit_review'));
        add_action('wp_ajax_nopriv_submit_ai_review', array($this, 'handle_submit_review'));
        add_action('wp_ajax_test_chatgpt_api', array($this, 'handle_test_api'));
        add_action('wp_ajax_test_gemini_api', array($this, 'handle_test_api'));
        
        // Admin hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once AI_PRG_PLUGIN_DIR . 'includes/class-api-factory.php';
        require_once AI_PRG_PLUGIN_DIR . 'includes/class-chatgpt-api.php';
        require_once AI_PRG_PLUGIN_DIR . 'includes/class-gemini-api.php';
        require_once AI_PRG_PLUGIN_DIR . 'includes/class-frontend-handler.php';
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load text domain for translations
        load_plugin_textdomain('ai-product-review-generator', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Enqueue frontend scripts and styles
     */
    public function enqueue_scripts() {
        if (is_product()) {
            wp_enqueue_script(
                'ai-prg-frontend',
                AI_PRG_PLUGIN_URL . 'assets/js/frontend.js',
                array('jquery'),
                AI_PRG_VERSION,
                true
            );
            
            wp_enqueue_style(
                'ai-prg-frontend',
                AI_PRG_PLUGIN_URL . 'assets/css/frontend.css',
                array(),
                AI_PRG_VERSION
            );
            
            // Get current product ID
            global $product;
            $product_id = 0;
            
            // Try multiple methods to get product ID
            if ($product && is_object($product) && method_exists($product, 'get_id')) {
                $product_id = $product->get_id();
            } elseif (is_product()) {
                $product_id = get_the_ID();
            } elseif (function_exists('wc_get_product') && isset($_GET['product_id'])) {
                $product_id = intval($_GET['product_id']);
            } elseif (function_exists('wc_get_product') && isset($_POST['product_id'])) {
                $product_id = intval($_POST['product_id']);
            }
            
            // Fallback: try to get from WooCommerce global
            if (!$product_id && function_exists('wc_get_product')) {
                $current_product = wc_get_product();
                if ($current_product) {
                    $product_id = $current_product->get_id();
                }
            }
            
            // Debug: Log product ID detection
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('AI PRG: Detected Product ID: ' . $product_id . ' on page: ' . get_the_ID());
            }
            
            // Localize script for AJAX
            wp_localize_script('ai-prg-frontend', 'aiPrgAjax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('ai_prg_nonce'),
                'product_id' => $product_id,
                'strings' => array(
                    'generating' => __('Generating review...', 'ai-product-review-generator'),
                    'error' => __('Error generating review. Please try again.', 'ai-product-review-generator'),
                    'success' => __('Review generated successfully!', 'ai-product-review-generator'),
                    'submit_success' => __('Review submitted successfully!', 'ai-product-review-generator'),
                    'submit_error' => __('Error submitting review. Please try again.', 'ai-product-review-generator'),
                )
            ));
        }
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        if ('toplevel_page_ai-product-review-generator' === $hook) {
            wp_enqueue_style(
                'ai-prg-admin',
                AI_PRG_PLUGIN_URL . 'assets/css/admin.css',
                array(),
                AI_PRG_VERSION
            );
        }
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('AI Product Review Generator', 'ai-product-review-generator'),
            __('AI Review Generator', 'ai-product-review-generator'),
            'manage_options',
            'ai-product-review-generator',
            array($this, 'admin_page'),
            'dashicons-edit-page',
            30
        );
    }
    
    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting('ai_prg_settings', 'ai_prg_api_platform');
        register_setting('ai_prg_settings', 'ai_prg_openai_api_key');
        register_setting('ai_prg_settings', 'ai_prg_gemini_api_key');
        register_setting('ai_prg_settings', 'ai_prg_enabled');
        register_setting('ai_prg_settings', 'ai_prg_review_length');
        register_setting('ai_prg_settings', 'ai_prg_review_tone');
        register_setting('ai_prg_settings', 'ai_prg_custom_prompt');
    }
    
    /**
     * Admin page callback
     */
    public function admin_page() {
        include AI_PRG_PLUGIN_DIR . 'templates/admin-settings.php';
    }
    
    /**
     * Handle AJAX request for generating review
     */
    public function handle_generate_review() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ai_prg_nonce')) {
            wp_die(__('Security check failed', 'ai-product-review-generator'));
        }
        
        $product_id = intval($_POST['product_id']);
        $user_input = sanitize_textarea_field($_POST['user_input']);
        $review_length = sanitize_text_field($_POST['review_length']);
        $review_tone = sanitize_text_field($_POST['review_tone']);
        
        if (!$product_id || !$user_input) {
            wp_send_json_error(__('Missing required data', 'ai-product-review-generator'));
        }
        
        $api_instance = AI_PRG_API_Factory::get_api_instance();
        $generated_review = $api_instance->generate_review($product_id, $user_input, $review_length, $review_tone);
        
        if ($generated_review) {
            wp_send_json_success(array(
                'review' => $generated_review,
                'message' => __('Review generated successfully!', 'ai-product-review-generator')
            ));
        } else {
            // Get specific error message from API
            $error_message = __('Failed to generate review', 'ai-product-review-generator');
            
            // Try to get more specific error from API class
            if (method_exists($api_instance, 'get_last_error')) {
                $last_error = $api_instance->get_last_error();
                if ($last_error) {
                    $error_message = $this->get_user_friendly_error_message($last_error);
                }
            }
            
            wp_send_json_error($error_message);
        }
    }
    
    /**
     * Handle AJAX request for testing API connection
     */
    public function handle_test_api() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ai_prg_test_nonce')) {
            wp_die(__('Security check failed', 'ai-product-review-generator'));
        }
        
        $api_instance = AI_PRG_API_Factory::get_api_instance();
        $result = $api_instance->test_connection();
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }

    /**
     * Handle AJAX request for submitting review
     */
    public function handle_submit_review() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'ai_prg_nonce')) {
            wp_die(__('Security check failed', 'ai-product-review-generator'));
        }
        
        $product_id = intval($_POST['product_id']);
        $review_content = sanitize_textarea_field($_POST['review_content']);
        $rating = intval($_POST['rating']);
        $review_title = sanitize_text_field($_POST['review_title']);
        
        if (!$product_id || !$review_content || !$rating) {
            wp_send_json_error(__('Missing required data', 'ai-product-review-generator'));
        }
        
        // Check if user is logged in
        if (!is_user_logged_in()) {
            wp_send_json_error(__('You must be logged in to submit a review', 'ai-product-review-generator'));
        }
        
        // Submit the review using WooCommerce review system
        $comment_data = array(
            'comment_post_ID' => $product_id,
            'comment_author' => wp_get_current_user()->display_name,
            'comment_author_email' => wp_get_current_user()->user_email,
            'comment_content' => $review_content,
            'comment_type' => 'review',
            'comment_meta' => array(
                'rating' => $rating
            )
        );
        
        $comment_id = wp_insert_comment($comment_data);
        
        if ($comment_id) {
            // Add review title if provided
            if ($review_title) {
                update_comment_meta($comment_id, 'review_title', $review_title);
            }
            
            // Mark as AI generated
            update_comment_meta($comment_id, 'ai_generated', true);
            
            wp_send_json_success(array(
                'message' => __('Review submitted successfully!', 'ai-product-review-generator'),
                'comment_id' => $comment_id
            ));
        } else {
            wp_send_json_error(__('Failed to submit review', 'ai-product-review-generator'));
        }
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Set default options
        add_option('ai_prg_enabled', '1');
        add_option('ai_prg_review_length', 'medium');
        add_option('ai_prg_review_tone', 'balanced');
        
        // Create database tables if needed
        $this->create_tables();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clean up if needed
    }
    
    /**
     * Create database tables
     */
    private function create_tables() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'ai_prg_review_logs';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            product_id bigint(20) NOT NULL,
            user_id bigint(20) NOT NULL,
            user_input text NOT NULL,
            generated_review longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Get user-friendly error message
     */
    private function get_user_friendly_error_message($error) {
        $message = $error['message'];
        $code = $error['code'];
        $type = $error['type'];
        
        // Handle quota exceeded error
        if (strpos($message, 'quota') !== false || strpos($message, 'billing') !== false) {
            return 'API quota exceeded. Please check your OpenAI billing and add credits to your account.';
        }
        
        // Handle invalid API key
        if (strpos($message, 'invalid') !== false && strpos($message, 'key') !== false) {
            return 'Invalid API key. Please check your OpenAI API key in the settings.';
        }
        
        // Handle rate limiting
        if (strpos($message, 'rate') !== false || strpos($message, 'limit') !== false) {
            return 'Rate limit exceeded. Please wait a moment and try again.';
        }
        
        // Handle authentication errors
        if ($code === 'invalid_api_key' || $code === 'authentication_error') {
            return 'Authentication failed. Please verify your OpenAI API key.';
        }
        
        // Handle server errors
        if ($code === 'server_error' || $type === 'server_error') {
            return 'OpenAI server error. Please try again later.';
        }
        
        // Default message
        return 'API Error: ' . $message;
    }

    /**
     * Add AI review generator to product page
     */
    public function add_review_generator_to_product() {
        if (is_product() && get_option('ai_prg_enabled')) {
            $frontend_handler = new AI_PRG_Frontend_Handler();
            $frontend_handler->display_review_generator();
        }
    }
}

// Initialize the plugin
function ai_product_review_generator_init() {
    return AI_Product_Review_Generator::get_instance();
}

// Hook into WooCommerce
add_action('woocommerce_single_product_summary', array(ai_product_review_generator_init(), 'add_review_generator_to_product'), 25);

// Initialize plugin
ai_product_review_generator_init();

<?php
/**
 * API Factory Class - Handles switching between different AI platforms
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_PRG_API_Factory {
    
    /**
     * Get the appropriate API instance based on settings
     */
    public static function get_api_instance() {
        $platform = get_option('ai_prg_api_platform', 'chatgpt');
        
        switch ($platform) {
            case 'gemini':
                require_once AI_PRG_PLUGIN_DIR . 'includes/class-gemini-api.php';
                return new AI_PRG_Gemini_API();
                
            case 'chatgpt':
            default:
                require_once AI_PRG_PLUGIN_DIR . 'includes/class-chatgpt-api.php';
                return new AI_PRG_ChatGPT_API();
        }
    }
    
    /**
     * Get available platforms
     */
    public static function get_available_platforms() {
        return array(
            'chatgpt' => array(
                'name' => 'ChatGPT (OpenAI)',
                'description' => 'High-quality AI with pay-per-use pricing',
                'cost' => 'Pay-per-use (~$0.01-0.05 per review)',
                'free_tier' => false,
                'api_key_url' => 'https://platform.openai.com/api-keys',
                'billing_url' => 'https://platform.openai.com/account/billing'
            ),
            'gemini' => array(
                'name' => 'Gemini (Google)',
                'description' => 'Google\'s AI with generous free tier',
                'cost' => 'Free tier available, then pay-per-use',
                'free_tier' => true,
                'api_key_url' => 'https://makersuite.google.com/app/apikey',
                'billing_url' => 'https://console.cloud.google.com/billing'
            )
        );
    }
    
    /**
     * Get current platform info
     */
    public static function get_current_platform_info() {
        $platform = get_option('ai_prg_api_platform', 'chatgpt');
        $platforms = self::get_available_platforms();
        
        return isset($platforms[$platform]) ? $platforms[$platform] : $platforms['chatgpt'];
    }
    
    /**
     * Check if current platform is properly configured
     */
    public static function is_platform_configured() {
        $platform = get_option('ai_prg_api_platform', 'chatgpt');
        
        switch ($platform) {
            case 'gemini':
                return !empty(get_option('ai_prg_gemini_api_key'));
                
            case 'chatgpt':
            default:
                return !empty(get_option('ai_prg_openai_api_key'));
        }
    }
    
    /**
     * Get the API key option name for current platform
     */
    public static function get_api_key_option_name() {
        $platform = get_option('ai_prg_api_platform', 'chatgpt');
        
        switch ($platform) {
            case 'gemini':
                return 'ai_prg_gemini_api_key';
                
            case 'chatgpt':
            default:
                return 'ai_prg_openai_api_key';
        }
    }
    
    /**
     * Get platform-specific settings
     */
    public static function get_platform_settings() {
        $platform = get_option('ai_prg_api_platform', 'chatgpt');
        
        switch ($platform) {
            case 'gemini':
                return array(
                    'api_key_option' => 'ai_prg_gemini_api_key',
                    'test_action' => 'test_gemini_api',
                    'model_name' => 'Gemini Pro',
                    'supports_streaming' => false
                );
                
            case 'chatgpt':
            default:
                return array(
                    'api_key_option' => 'ai_prg_openai_api_key',
                    'test_action' => 'test_chatgpt_api',
                    'model_name' => 'GPT-3.5-turbo',
                    'supports_streaming' => true
                );
        }
    }
}

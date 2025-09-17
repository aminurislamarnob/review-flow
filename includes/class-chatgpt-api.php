<?php
/**
 * OpenAI ChatGPT API Integration Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class AI_PRG_ChatGPT_API {
    
    private $api_key;
    private $api_url = 'https://api.openai.com/v1/chat/completions';
    private $last_error = null;
    
    public function __construct() {
        $this->api_key = get_option('ai_prg_openai_api_key');
    }
    
    /**
     * Generate product review using ChatGPT AI
     */
    public function generate_review($product_id, $user_input, $review_length = 'medium', $review_tone = 'balanced') {
        if (!$this->api_key) {
            return false;
        }
        
        $product = wc_get_product($product_id);
        if (!$product) {
            return false;
        }
        
        // Get product information
        $product_name = $product->get_name();
        $product_description = $product->get_description();
        $product_short_description = $product->get_short_description();
        $product_price = $product->get_price();
        $product_categories = wp_get_post_terms($product_id, 'product_cat', array('fields' => 'names'));
        
        // Build the prompt
        $prompt = $this->build_prompt($product_name, $product_description, $product_short_description, $product_price, $product_categories, $user_input, $review_length, $review_tone);
        
        // Make API request
        $response = $this->make_api_request($prompt);
        
        if ($response && isset($response['choices'][0]['message']['content'])) {
            return $response['choices'][0]['message']['content'];
        }
        
        return false;
    }
    
    /**
     * Build the prompt for ChatGPT AI
     */
    private function build_prompt($product_name, $product_description, $product_short_description, $product_price, $product_categories, $user_input, $review_length, $review_tone) {
        $custom_prompt = get_option('ai_prg_custom_prompt');
        
        if ($custom_prompt) {
            $prompt = $custom_prompt;
        } else {
            $prompt = "You are an expert product reviewer. Write a detailed, honest product review based on the following information:\n\n";
        }
        
        $prompt .= "PRODUCT INFORMATION:\n";
        $prompt .= "Product Name: {$product_name}\n";
        
        if ($product_price) {
            $prompt .= "Price: \${$product_price}\n";
        }
        
        if ($product_categories) {
            $prompt .= "Categories: " . implode(', ', $product_categories) . "\n";
        }
        
        if ($product_short_description) {
            $prompt .= "Short Description: {$product_short_description}\n";
        }
        
        if ($product_description) {
            $prompt .= "Full Description: {$product_description}\n";
        }
        
        $prompt .= "\nUSER INPUT:\n";
        $prompt .= "{$user_input}\n\n";
        
        // Add length and tone instructions
        $length_instructions = $this->get_length_instructions($review_length);
        $tone_instructions = $this->get_tone_instructions($review_tone);
        
        $prompt .= "REVIEW REQUIREMENTS:\n";
        $prompt .= "Length: {$length_instructions}\n";
        $prompt .= "Tone: {$tone_instructions}\n\n";
        
        $prompt .= "Please write a comprehensive product review that:\n";
        $prompt .= "1. Incorporates the user's input and perspective\n";
        $prompt .= "2. References specific product features and details\n";
        $prompt .= "3. Provides honest pros and cons\n";
        $prompt .= "4. Includes a star rating recommendation (1-5 stars)\n";
        $prompt .= "5. Is written in a natural, conversational tone\n";
        $prompt .= "6. Is helpful for other potential buyers\n\n";
        
        $prompt .= "Format your response as a complete product review ready for publication.";
        
        return $prompt;
    }
    
    /**
     * Get length instructions based on selected option
     */
    private function get_length_instructions($length) {
        switch ($length) {
            case 'short':
                return 'Write a concise review (100-200 words)';
            case 'long':
                return 'Write a detailed review (400-600 words)';
            case 'medium':
            default:
                return 'Write a balanced review (200-400 words)';
        }
    }
    
    /**
     * Get tone instructions based on selected option
     */
    private function get_tone_instructions($tone) {
        switch ($tone) {
            case 'positive':
                return 'Write with an overall positive tone, highlighting strengths';
            case 'critical':
                return 'Write with a critical tone, focusing on potential issues and limitations';
            case 'balanced':
            default:
                return 'Write with a balanced tone, presenting both pros and cons fairly';
        }
    }
    
    /**
     * Make API request to OpenAI ChatGPT
     */
    private function make_api_request($prompt) {
        $data = array(
            'model' => 'gpt-3.5-turbo',
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'You are an expert product reviewer who writes detailed, honest, and helpful product reviews.'
                ),
                array(
                    'role' => 'user',
                    'content' => $prompt
                )
            ),
            'max_tokens' => 1000,
            'temperature' => 0.7,
            'top_p' => 1,
            'frequency_penalty' => 0,
            'presence_penalty' => 0
        );
        
        $args = array(
            'method' => 'POST',
            'headers' => array(
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key,
            ),
            'body' => json_encode($data),
            'timeout' => 30,
        );
        
        $response = wp_remote_request($this->api_url, $args);
        
        if (is_wp_error($response)) {
            error_log('AI PRG ChatGPT API Error: ' . $response->get_error_message());
            return false;
        }
        
        $body = wp_remote_retrieve_body($response);
        $decoded_response = json_decode($body, true);
        
        if (isset($decoded_response['error'])) {
            $error_message = $decoded_response['error']['message'];
            $error_code = isset($decoded_response['error']['code']) ? $decoded_response['error']['code'] : 'unknown';
            
            error_log('AI PRG ChatGPT API Error: ' . $error_message);
            
            // Store error details for better user feedback
            $this->last_error = array(
                'message' => $error_message,
                'code' => $error_code,
                'type' => isset($decoded_response['error']['type']) ? $decoded_response['error']['type'] : 'unknown'
            );
            
            return false;
        }
        
        return $decoded_response;
    }
    
    /**
     * Test API connection
     */
    public function test_connection() {
        if (!$this->api_key) {
            return array('success' => false, 'message' => 'API key not configured');
        }
        
        $test_prompt = "Write a short test review for a sample product.";
        $response = $this->make_api_request($test_prompt);
        
        if ($response && isset($response['choices'][0]['message']['content'])) {
            return array('success' => true, 'message' => 'API connection successful');
        }
        
        // Provide specific error messages based on the error type
        if ($this->last_error) {
            $error_message = $this->get_user_friendly_error_message($this->last_error);
            return array('success' => false, 'message' => $error_message);
        }
        
        return array('success' => false, 'message' => 'API connection failed - Unknown error');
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
     * Get last error details
     */
    public function get_last_error() {
        return $this->last_error;
    }
    
    /**
     * Log review generation for analytics
     */
    public function log_review_generation($product_id, $user_id, $user_input, $generated_review) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'ai_prg_review_logs';
        
        $wpdb->insert(
            $table_name,
            array(
                'product_id' => $product_id,
                'user_id' => $user_id,
                'user_input' => $user_input,
                'generated_review' => $generated_review,
                'created_at' => current_time('mysql')
            ),
            array('%d', '%d', '%s', '%s', '%s')
        );
    }
}

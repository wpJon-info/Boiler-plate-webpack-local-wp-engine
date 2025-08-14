<?php
/**
 * API Loader - Initialize all API components
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Api;

class ApiLoader {
    
    /**
     * Initialize all API components
     */
    public static function init() {
        // Load API classes
        self::load_dependencies();
        
        // Initialize endpoints
        BatchIngestionEndpoint::init();
        
        // Add CORS headers for API
        add_action('rest_api_init', array(__CLASS__, 'add_cors_headers'), 15);
        
        // Add API documentation link
        add_filter('rest_index', array(__CLASS__, 'add_api_info'));
    }
    
    /**
     * Load required dependencies
     */
    private static function load_dependencies() {
        $files = array(
            'ResponseHandler.php',
            'ApiKeyValidator.php',
            'BatchIngestionEndpoint.php',
        );
        
        foreach ($files as $file) {
            require_once __DIR__ . '/' . $file;
        }
    }
    
    /**
     * Add CORS headers for API requests
     */
    public static function add_cors_headers() {
        // Only add CORS headers for our API endpoints
        if (!self::is_leads_api_request()) {
            return;
        }
        
        // Remove default X-Pingback header
        remove_action('wp_head', 'rest_output_link_header', 11);
        
        // Add CORS headers
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
        header('Access-Control-Allow-Headers: X-API-Key, Content-Type');
        header('Access-Control-Max-Age: 86400');
        
        // Handle preflight requests
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            status_header(200);
            exit();
        }
    }
    
    /**
     * Check if current request is for leads API
     */
    private static function is_leads_api_request() {
        $request_uri = $_SERVER['REQUEST_URI'] ?? '';
        return strpos($request_uri, '/wp-json/leads/v1') !== false;
    }
    
    /**
     * Add API info to REST index
     */
    public static function add_api_info($response) {
        // Check if $response is a WP_REST_Response object
        if (is_object($response) && $response instanceof \WP_REST_Response) {
            // Get the data from the response object
            $data = $response->get_data();
            
            // Add our API info
            $data['duinav_leads'] = array(
                'name'        => 'DUINAV Leads API',
                'description' => 'API for ingesting lead data batches',
                'version'     => '1.0.0',
                'endpoints'   => array(
                    'ingest-batch' => rest_url('leads/v1/ingest-batch'),
                    'health'       => rest_url('leads/v1/health'),
                ),
            );
            
            // Set the modified data back to the response
            $response->set_data($data);
            
            return $response;
        }
        
        // If it's not a WP_REST_Response object, treat it as an array (backward compatibility)
        $response['duinav_leads'] = array(
            'name'        => 'DUINAV Leads API',
            'description' => 'API for ingesting lead data batches',
            'version'     => '1.0.0',
            'endpoints'   => array(
                'ingest-batch' => rest_url('leads/v1/ingest-batch'),
                'health'       => rest_url('leads/v1/health'),
            ),
        );
        
        return $response;
    }
}
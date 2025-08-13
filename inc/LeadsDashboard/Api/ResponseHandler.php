<?php
/**
 * API Response Handler
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Api;

class ResponseHandler {
    
    /**
     * Send success response
     */
    public static function success($data = array(), $message = 'Success', $status_code = 200) {
        $response = array(
            'success' => true,
            'message' => $message,
            'data'    => $data,
        );
        
        return new \WP_REST_Response($response, $status_code);
    }
    
    /**
     * Send error response
     */
    public static function error($message = 'Error', $status_code = 400, $data = array()) {
        $response = array(
            'success' => false,
            'message' => $message,
            'data'    => $data,
        );
        
        return new \WP_REST_Response($response, $status_code);
    }
    
    /**
     * Convert WP_Error to REST response
     */
    public static function from_wp_error(\WP_Error $error) {
        $status_code = 500;
        $data = $error->get_error_data();
        
        if (isset($data['status'])) {
            $status_code = $data['status'];
            unset($data['status']);
        }
        
        return self::error(
            $error->get_error_message(),
            $status_code,
            array(
                'code'         => $error->get_error_code(),
                'details'      => $data,
                'all_messages' => $error->get_error_messages(),
            )
        );
    }
    
    /**
     * Send paginated response
     */
    public static function paginated($data, $total_items, $page = 1, $per_page = 20) {
        $total_pages = ceil($total_items / $per_page);
        
        return self::success(array(
            'items'       => $data,
            'pagination'  => array(
                'total_items' => $total_items,
                'total_pages' => $total_pages,
                'page'        => $page,
                'per_page'    => $per_page,
                'has_next'    => $page < $total_pages,
                'has_prev'    => $page > 1,
            ),
        ));
    }
    
    /**
     * Send batch response
     */
    public static function batch($results) {
        $total = count($results);
        $successful = 0;
        $failed = 0;
        
        foreach ($results as $result) {
            if ($result['success']) {
                $successful++;
            } else {
                $failed++;
            }
        }
        
        return self::success(array(
            'total'      => $total,
            'successful' => $successful,
            'failed'     => $failed,
            'results'    => $results,
        ));
    }
}
<?php
/**
 * Whitepages Data Parser
 * 
 * Parses lead data from the Whitepages format into normalized database records
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Processing;

class WhitepagesParser {
    
    /**
     * Parse a single lead record from Whitepages format
     * 
     * @param array $raw_lead Raw lead data from JSON
     * @return array|false Parsed lead data ready for database insertion, or false on error
     */
    public static function parse_lead($raw_lead) {
        try {
            // Extract and validate required fields
            if (empty($raw_lead['Defendant Name']) || empty($raw_lead['State'])) {
                error_log('[WhitepagesParser] Missing required fields: ' . json_encode($raw_lead));
                return false;
            }
            
            // Parse name
            $name_parts = self::parse_defendant_name($raw_lead['Defendant Name']);
            
            // Parse address
            $address_parts = self::parse_mailing_address($raw_lead['Mailing Address'] ?? '');
            
            // Parse contact info
            $phone_data = self::parse_phone_numbers($raw_lead['Phone Numbers'] ?? '');
            $email_data = self::parse_email_addresses($raw_lead['Email Addresses'] ?? '');
            
            // Build the parsed lead array
            $parsed_lead = array(
                // Name fields
                'first_name' => $name_parts['first_name'],
                'middle_name' => $name_parts['middle_name'],
                'last_name' => $name_parts['last_name'],
                'full_name' => $raw_lead['Defendant Name'],
                
                // Address fields
                'street_address' => $address_parts['street'],
                'city' => $address_parts['city'],
                'state' => $raw_lead['State'],
                'zip_code' => $address_parts['zip'],
                'full_address' => $raw_lead['Mailing Address'] ?? '',
                
                // Contact fields
                'primary_phone' => $phone_data['primary'],
                'secondary_phone' => $phone_data['secondary'],
                'all_phones' => $phone_data['all'],
                'primary_email' => $email_data['primary'],
                'secondary_email' => $email_data['secondary'],
                'all_emails' => $email_data['all'],
                
                // Other fields
                'dob_year' => self::parse_dob($raw_lead['DOB'] ?? ''),
                
                // Metadata
                'source' => 'whitepages',
                'raw_data' => json_encode($raw_lead), // Store original for reference
                'data_hash' => self::generate_data_hash($raw_lead),
                'created_at' => current_time('mysql'),
                'updated_at' => current_time('mysql')
            );
            
            return $parsed_lead;
            
        } catch (\Exception $e) {
            error_log('[WhitepagesParser] Parse error: ' . $e->getMessage());
            error_log('[WhitepagesParser] Raw data: ' . json_encode($raw_lead));
            return false;
        }
    }
    
    /**
     * Parse defendant name into components
     * Handles various formats including concatenated names
     * 
     * @param string $full_name
     * @return array
     */
    private static function parse_defendant_name($full_name) {
        $full_name = trim($full_name);
        $full_name = preg_replace('/\s+/', ' ', $full_name); // Normalize spaces
        
        // Default values
        $result = [
            'first_name' => '',
            'middle_name' => '',
            'last_name' => ''
        ];
        
        // Handle empty name
        if (empty($full_name)) {
            return $result;
        }
        
        // Split by spaces
        $parts = explode(' ', $full_name);
        $count = count($parts);
        
        if ($count == 1) {
            // Single word - might be concatenated like "SMITHJONES"
            // Try to split by capital letters
            if (preg_match('/^([A-Z][a-z]+)([A-Z][a-z]+)$/', $parts[0], $matches)) {
                $result['first_name'] = $matches[1];
                $result['last_name'] = $matches[2];
            } else {
                // Can't split, treat as last name
                $result['last_name'] = $parts[0];
            }
        } elseif ($count == 2) {
            // Two parts: First Last
            $result['first_name'] = $parts[0];
            $result['last_name'] = $parts[1];
        } elseif ($count == 3) {
            // Three parts: First Middle Last
            $result['first_name'] = $parts[0];
            $result['middle_name'] = $parts[1];
            $result['last_name'] = $parts[2];
        } else {
            // Four or more parts: First Middle... Last
            $result['first_name'] = $parts[0];
            $result['last_name'] = array_pop($parts); // Last element
            array_shift($parts); // Remove first element
            $result['middle_name'] = implode(' ', $parts); // Everything in between
        }
        
        // Normalize case
        $result['first_name'] = ucwords(strtolower($result['first_name']));
        $result['middle_name'] = ucwords(strtolower($result['middle_name']));
        $result['last_name'] = ucwords(strtolower($result['last_name']));
        
        return $result;
    }
    
    /**
     * Parse mailing address into components
     * 
     * @param string $address
     * @return array
     */
    private static function parse_mailing_address($address) {
        $result = [
            'street' => '',
            'city' => '',
            'state' => '',
            'zip' => ''
        ];
        
        $address = trim($address);
        if (empty($address)) {
            return $result;
        }
        
        // Try to match pattern: "123 Main St City ST 12345"
        // This regex is flexible and handles various formats
        $pattern = '/^(.+?)\s+([A-Za-z\s]+)\s+([A-Z]{2})\s+(\d{5}(?:-\d{4})?)$/';
        
        if (preg_match($pattern, $address, $matches)) {
            $result['street'] = trim($matches[1]);
            $result['city'] = trim($matches[2]);
            $result['state'] = $matches[3];
            $result['zip'] = $matches[4];
        } else {
            // Fallback: just store the whole thing as street
            $result['street'] = $address;
        }
        
        return $result;
    }
    
    /**
     * Parse phone numbers
     * 
     * @param string $phone_string
     * @return array
     */
    private static function parse_phone_numbers($phone_string) {
        $result = [
            'primary' => '',
            'secondary' => '',
            'all' => ''
        ];
        
        $phone_string = trim($phone_string);
        
        // Handle special cases
        if (empty($phone_string) || 
            strtolower($phone_string) === 'no phone' || 
            strtolower($phone_string) === 'nan' ||
            $phone_string === 'N/A') {
            return $result;
        }
        
        // Split by common delimiters
        $phones = preg_split('/[;,|]/', $phone_string);
        $cleaned_phones = array();
        
        foreach ($phones as $phone) {
            $cleaned = self::clean_phone_number(trim($phone));
            if ($cleaned) {
                $cleaned_phones[] = $cleaned;
            }
        }
        
        if (!empty($cleaned_phones)) {
            $result['primary'] = $cleaned_phones[0];
            if (count($cleaned_phones) > 1) {
                $result['secondary'] = $cleaned_phones[1];
            }
            $result['all'] = implode('; ', $cleaned_phones);
        }
        
        return $result;
    }
    
    /**
     * Clean and format a single phone number
     * 
     * @param string $phone
     * @return string|null
     */
    private static function clean_phone_number($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Check if valid length
        if (strlen($phone) < 10 || strlen($phone) > 11) {
            return null;
        }
        
        // Remove leading 1 if 11 digits
        if (strlen($phone) == 11 && $phone[0] == '1') {
            $phone = substr($phone, 1);
        }
        
        // Format as (XXX) XXX-XXXX
        if (strlen($phone) == 10) {
            return sprintf('(%s) %s-%s', 
                substr($phone, 0, 3),
                substr($phone, 3, 3),
                substr($phone, 6, 4)
            );
        }
        
        return null;
    }
    
    /**
     * Parse email addresses
     * 
     * @param string $email_string
     * @return array
     */
    private static function parse_email_addresses($email_string) {
        $result = [
            'primary' => '',
            'secondary' => '',
            'all' => ''
        ];
        
        $email_string = trim($email_string);
        
        // Handle special cases
        if (empty($email_string) || 
            strtolower($email_string) === 'no email' || 
            strtolower($email_string) === 'nan' ||
            $email_string === 'N/A') {
            return $result;
        }
        
        // Split by common delimiters
        $emails = preg_split('/[;,|]/', $email_string);
        $valid_emails = array();
        
        foreach ($emails as $email) {
            $cleaned = trim($email);
            if (filter_var($cleaned, FILTER_VALIDATE_EMAIL)) {
                $valid_emails[] = strtolower($cleaned);
            }
        }
        
        // Remove duplicates
        $valid_emails = array_unique($valid_emails);
        $valid_emails = array_values($valid_emails); // Re-index
        
        if (!empty($valid_emails)) {
            $result['primary'] = $valid_emails[0];
            if (count($valid_emails) > 1) {
                $result['secondary'] = $valid_emails[1];
            }
            $result['all'] = implode('; ', $valid_emails);
        }
        
        return $result;
    }
    
    /**
     * Parse DOB year
     * 
     * @param string $dob
     * @return string
     */
    private static function parse_dob($dob) {
        $dob = trim($dob);
        
        if (empty($dob) || strtolower($dob) === 'nan') {
            return '';
        }
        
        // Extract 4-digit year
        if (preg_match('/\b(19\d{2}|20\d{2})\b/', $dob, $matches)) {
            return $matches[1];
        }
        
        // If it's already just a year
        if (preg_match('/^\d{4}$/', $dob)) {
            return $dob;
        }
        
        return '';
    }
    
    /**
     * Generate a hash for duplicate detection
     * 
     * @param array $lead_data
     * @return string
     */
    private static function generate_data_hash($lead_data) {
        // Create a consistent string from key fields
        $hash_string = strtolower(trim($lead_data['Defendant Name'] ?? '')) . '|' .
                      strtolower(trim($lead_data['State'] ?? '')) . '|' .
                      trim($lead_data['DOB'] ?? '');
        
        return md5($hash_string);
    }
    
    /**
     * Validate parsed lead data
     * 
     * @param array $parsed_lead
     * @return bool
     */
    public static function validate_lead($parsed_lead) {
        // Must have at least a last name
        if (empty($parsed_lead['last_name'])) {
            error_log('[WhitepagesParser] Validation failed: No last name');
            return false;
        }
        
        // Must have a state
        if (empty($parsed_lead['state'])) {
            error_log('[WhitepagesParser] Validation failed: No state');
            return false;
        }
        
        // Accept any non-empty state value (both abbreviations and full names)
        // Just ensure it has some minimum length
        if (strlen($parsed_lead['state']) < 2) {
            error_log('[WhitepagesParser] Validation failed: Invalid state - ' . $parsed_lead['state']);
            return false;
        }
        
        return true;
    }
}
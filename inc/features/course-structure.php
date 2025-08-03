<?php
/**
 * Course and Module Structure
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get modules structure - customize this based on your needs
 */
function duinav_get_modules_structure() {
    return array(
        1 => array(
            'title' => 'Personalized Assessment & Action Plan',
            'description' => 'Complete questionnaire and receive your customized roadmap',
            'lessons' => array(
                0 => 'Complete Initial Assessment',
                1 => 'Review Your Personalized Plan', 
                2 => 'Download Action Checklist'
            )
        ),
        2 => array(
            'title' => 'Emergency "Getting Started" Checklist',
            'description' => 'Critical first 10 days to protect your driving privileges',
            'lessons' => array(
                0 => 'Understanding Your Timeline',
                1 => 'DMV Hearing Request',
                2 => 'License Protection Strategies', 
                3 => 'Emergency Contact List'
            )
        ),
        3 => array(
            'title' => 'Vetted Resource Directory',
            'description' => 'Pre-approved DUI schools, IID providers, and applications',
            'lessons' => array(
                0 => 'DUI School Directory',
                1 => 'IID Provider Comparison'
            )
        ),
        4 => array(
            'title' => 'Sanctions & Reinstatement Masterclass',
            'description' => 'Understanding fines, penalties, and license reinstatement',
            'lessons' => array(
                0 => 'Fine Structure Overview',
                1 => 'License Suspension Process',
                2 => 'Reinstatement Requirements',
                3 => 'Payment Plan Options',
                4 => 'Timeline Planning'
            )
        ),
        5 => array(
            'title' => 'Ignition Interlock Device (IID) Complete Guide',
            'description' => 'Everything you need to know about IID requirements and installation',
            'lessons' => array(
                0 => 'Understanding IID Requirements',
                1 => 'Choosing the Right Provider',
                2 => 'Installation Process',
                3 => 'Maintenance & Calibration',
                4 => 'Removal Process'
            )
        ),
        6 => array(
            'title' => 'DETER Program Deep Dive',
            'description' => 'Wet reckless plea bargain program eligibility and process',
            'lessons' => array(
                0 => 'DETER Eligibility Requirements',
                1 => 'Application Process',
                2 => 'Program Requirements',
                3 => 'Success Strategies'
            )
        ),
        7 => array(
            'title' => 'Interactive Forms & Court Prep',
            'description' => 'Downloadable resources and court preparation materials',
            'lessons' => array(
                0 => 'Court Forms Overview',
                1 => 'Filing Procedures',
                2 => 'Document Preparation',
                3 => 'Court Appearance Tips',
                4 => 'Follow-up Requirements',
                5 => 'Record Keeping'
            )
        ),
        8 => array(
            'title' => 'Attorney Selection & Legal Strategy',
            'description' => 'Finding the right attorney and working effectively with counsel',
            'lessons' => array(
                0 => 'Finding the Right Attorney',
                1 => 'Working with Legal Counsel',
                2 => 'Legal Strategy Planning'
            )
        )
    );
}
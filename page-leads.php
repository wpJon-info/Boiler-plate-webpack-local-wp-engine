<?php
/**
 * Template Name: Leads Dashboard
 * File: page-leads.php
 */

get_header(); ?>

<div class="leads-dashboard-wrapper">
    <div class="container">
        
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="header-content">
                <h1 class="dashboard-title">
                    <span class="icon">📊</span>
                    Leads Management
                </h1>
                <p class="dashboard-subtitle">Manage and track your course leads</p>
            </div>
            
            <!-- Summary Cards -->
            <div class="summary-cards">
                <div class="summary-card">
                    <div class="card-icon">👥</div>
                    <div class="card-content">
                        <div class="card-number">3</div>
                        <div class="card-label">Total Leads</div>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="card-icon">🆕</div>
                    <div class="card-content">
                        <div class="card-number">2</div>
                        <div class="card-label">New Leads</div>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="card-icon">📞</div>
                    <div class="card-content">
                        <div class="card-number">1</div>
                        <div class="card-label">Contacted</div>
                    </div>
                </div>
                
                <div class="summary-card">
                    <div class="card-icon">✅</div>
                    <div class="card-content">
                        <div class="card-number">0</div>
                        <div class="card-label">Converted</div>
                    </div>
                </div>
            </div>
        </div>
        

        
        <!-- Leads Table -->
        <div class="leads-table-wrapper">
            <div class="table-container">
                <table class="leads-table">
                    <thead>
                        <tr>
                            <th>Lead</th>
                            <th>Contact Info</th>
                            <th>Status</th>
                            <th>Source</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Real data based on JSON structure -->
                        <tr class="lead-row">
                            <td class="lead-info">
                                <div class="lead-details">
                                    <div class="lead-name">Andrew Lee Torres</div>
                                    <div class="lead-id">#001</div>
                                </div>
                            </td>
                            <td class="contact-info">
                                <div class="email">
                                    <span class="icon">✉️</span>
                                    <a href="mailto:andy.torres237@gmail.com">andy.torres237@gmail.com</a>
                                </div>
                                <div class="phone">
                                    <span class="icon">📞</span>
                                    <a href="tel:(800) 845-6167">(800) 845-6167</a>
                                </div>
                                <div class="address">
                                    <span class="icon">📍</span>
                                    <span>620 8TH ST W PALMETTO FL 34221</span>
                                </div>
                            </td>
                            <td class="lead-status">
                                <select class="status-select status-new">
                                    <option value="new" selected>New</option>
                                    <option value="contacted">Contacted</option>
                                    <option value="qualified">Qualified</option>
                                    <option value="converted">Converted</option>
                                    <option value="lost">Lost</option>
                                </select>
                            </td>
                            <td class="lead-source">
                                <select class="source-select">
                                    <option value="white-pages" selected>White Pages</option>
                                    <option value="website-form">Website Form</option>
                                    <option value="google-ads">Google Ads</option>
                                    <option value="facebook-ads">Facebook Ads</option>
                                    <option value="referral">Referral</option>
                                    <option value="linkedin">LinkedIn</option>
                                    <option value="organic-search">Organic Search</option>
                                    <option value="email-campaign">Email Campaign</option>
                                </select>
                            </td>
                            <td class="lead-date">
                                <div class="date-info">
                                    <div class="created-date">Dec 15, 2024</div>
                                    <div class="time-ago">2 hours ago</div>
                                </div>
                            </td>
                        </tr>
                        
                        <tr class="lead-row">
                            <td class="lead-info">
                                <div class="lead-details">
                                    <div class="lead-name">Angela Christine Lott</div>
                                    <div class="lead-id">#002</div>
                                </div>
                            </td>
                            <td class="contact-info">
                                <div class="email">
                                    <span class="icon">✉️</span>
                                    <a href="mailto:angelachristinelott@gmail.com">angelachristinelott@gmail.com</a>
                                </div>
                                <div class="phone">
                                    <span class="icon">📞</span>
                                    <a href="tel:(541) 290-6191">(541) 290-6191</a>
                                </div>
                                <div class="address">
                                    <span class="icon">📍</span>
                                    <span>1420 LAKEFRONT DR 3104 SARASOTA FL 34240</span>
                                </div>
                            </td>
                            <td class="lead-status">
                                <select class="status-select status-contacted">
                                    <option value="new">New</option>
                                    <option value="contacted" selected>Contacted</option>
                                    <option value="qualified">Qualified</option>
                                    <option value="converted">Converted</option>
                                    <option value="lost">Lost</option>
                                </select>
                            </td>
                            <td class="lead-source">
                                <select class="source-select">
                                    <option value="white-pages" selected>White Pages</option>
                                    <option value="website-form">Website Form</option>
                                    <option value="google-ads">Google Ads</option>
                                    <option value="facebook-ads">Facebook Ads</option>
                                    <option value="referral">Referral</option>
                                    <option value="linkedin">LinkedIn</option>
                                    <option value="organic-search">Organic Search</option>
                                    <option value="email-campaign">Email Campaign</option>
                                </select>
                            </td>
                            <td class="lead-date">
                                <div class="date-info">
                                    <div class="created-date">Dec 14, 2024</div>
                                    <div class="time-ago">1 day ago</div>
                                </div>
                            </td>
                        </tr>
                        
                        <tr class="lead-row">
                            <td class="lead-info">
                                <div class="lead-details">
                                    <div class="lead-name">Cierra Nichole Reaves</div>
                                    <div class="lead-id">#003</div>
                                </div>
                            </td>
                            <td class="contact-info">
                                <div class="email">
                                    <span class="icon">✉️</span>
                                    <a href="mailto:cecereaves5@gmail.com">cecereaves5@gmail.com</a>
                                </div>
                                <div class="phone">
                                    <span class="icon">📞</span>
                                    <span class="no-phone">No phone</span>
                                </div>
                                <div class="address">
                                    <span class="icon">📍</span>
                                    <span>6342 14TH ST E APT D37 BRADENTON FL 34203</span>
                                </div>
                            </td>
                            <td class="lead-status">
                                <select class="status-select status-new">
                                    <option value="new" selected>New</option>
                                    <option value="contacted">Contacted</option>
                                    <option value="qualified">Qualified</option>
                                    <option value="converted">Converted</option>
                                    <option value="lost">Lost</option>
                                </select>
                            </td>
                            <td class="lead-source">
                                <select class="source-select">
                                    <option value="white-pages" selected>White Pages</option>
                                    <option value="website-form">Website Form</option>
                                    <option value="google-ads">Google Ads</option>
                                    <option value="facebook-ads">Facebook Ads</option>
                                    <option value="referral">Referral</option>
                                    <option value="linkedin">LinkedIn</option>
                                    <option value="organic-search">Organic Search</option>
                                    <option value="email-campaign">Email Campaign</option>
                                </select>
                            </td>
                            <td class="lead-date">
                                <div class="date-info">
                                    <div class="created-date">Dec 13, 2024</div>
                                    <div class="time-ago">2 days ago</div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <div class="pagination-wrapper">
            <div class="pagination-info">
                <span>Showing 1 - 20 of 127 leads</span>
            </div>
            <div class="pagination-controls">
                <button class="btn btn-outline pagination-btn">Previous</button>
                <button class="btn btn-primary pagination-btn">1</button>
                <button class="btn btn-outline pagination-btn">2</button>
                <button class="btn btn-outline pagination-btn">3</button>
                <span class="pagination-ellipsis">...</span>
                <button class="btn btn-outline pagination-btn">7</button>
                <button class="btn btn-outline pagination-btn">Next</button>
            </div>
        </div>
        
    </div>
</div>

<?php get_footer(); ?>
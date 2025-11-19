<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/Response.php';

class LicenseController {
    private $db;
    private $conn;
    
    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }
    
    public function index() {
        try {
            $sql = "SELECT 
                lp.*,
                c.name as client_name,
                c.email as client_email,
                c.phone as client_phone
            FROM license_purchases lp
            LEFT JOIN clients c ON lp.client_id = c.id
            ORDER BY lp.created_at DESC";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $licenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            Response::success($licenses, 'Licenses retrieved successfully');
        } catch (PDOException $e) {
            error_log("Get licenses error: " . $e->getMessage());
            Response::error('Failed to fetch licenses: ' . $e->getMessage());
        }
    }
    
    public function show($id) {
        try {
            $sql = "SELECT 
                lp.*,
                c.name as client_name
            FROM license_purchases lp
            LEFT JOIN clients c ON lp.client_id = c.id
            WHERE lp.id = ? LIMIT 1";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$id]);
            $license = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$license) {
                Response::notFound('License not found');
            }
            
            Response::success($license, 'License retrieved successfully');
        } catch (PDOException $e) {
            error_log("Get license error: " . $e->getMessage());
            Response::error('Failed to fetch license: ' . $e->getMessage());
        }
    }
    
    public function store() {
        try {
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true);
            
            if (!$input) {
                Response::badRequest('Invalid JSON input');
            }
            
            $userStmt = $this->conn->query("SELECT id FROM users LIMIT 1");
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);
            $userId = $user ? $user['id'] : null;
            
            $licenseId = $this->generateUUID();
            
            $sql = "INSERT INTO license_purchases (
                id, client_id, user_id, tool_name, make, model, version, vendor,
                purchase_date, expiration_date, quantity, cost_per_user,
                total_cost, total_cost_inr, invoice_no, serial_no,
                currency_code, original_amount
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            // Convert empty strings to NULL for unique fields to avoid duplicate key errors
            // Trim first, then check if empty to properly handle whitespace-only values
            $serialNoRaw = isset($input['serial_no']) ? trim($input['serial_no']) : '';
            $serialNo = ($serialNoRaw === '' || $serialNoRaw === null) ? null : $serialNoRaw;
            
            $invoiceNoRaw = isset($input['invoice_no']) ? trim($input['invoice_no']) : '';
            $invoiceNo = ($invoiceNoRaw === '' || $invoiceNoRaw === null) ? null : $invoiceNoRaw;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                $licenseId,
                $input['client_id'] ?? null,
                $userId,
                $input['tool_name'] ?? '',
                $input['make'] ?? '',
                $input['model'] ?? '',
                $input['version'] ?? '',
                $input['vendor'] ?? '',
                $input['purchase_date'] ?? null,
                $input['expiration_date'] ?? null,
                $input['quantity'] ?? 1,
                $input['cost_per_user'] ?? 0,
                $input['total_cost'] ?? 0,
                $input['total_cost_inr'] ?? 0,
                $invoiceNo,
                $serialNo,
                $input['currency_code'] ?? 'INR',
                $input['original_amount'] ?? 0
            ]);
            
            $stmt = $this->conn->prepare("SELECT * FROM license_purchases WHERE id = ?");
            $stmt->execute([$licenseId]);
            $license = $stmt->fetch(PDO::FETCH_ASSOC);
            
            Response::success($license, 'License created successfully', 201);
        } catch (PDOException $e) {
            error_log("Create license error: " . $e->getMessage());
            Response::error('Failed to create license: ' . $e->getMessage());
        }
    }
    
    private function generateUUID() {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
    
    public function update($id) {
        try {
            $rawInput = file_get_contents('php://input');
            $input = json_decode($rawInput, true);
            
            if (!$input) {
                Response::badRequest('Invalid JSON input');
            }
            
            $sql = "UPDATE license_purchases SET 
                client_id = ?,
                tool_name = ?,
                make = ?,
                model = ?,
                version = ?,
                vendor = ?,
                purchase_date = ?,
                expiration_date = ?,
                cost_per_user = ?,
                total_cost = ?,
                total_cost_inr = ?,
                invoice_no = ?,
                serial_no = ?,
                currency_code = ?,
                original_amount = ?,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = ?";
            
            // Convert empty strings to NULL for unique fields to avoid duplicate key errors
            // Trim first, then check if empty to properly handle whitespace-only values
            $serialNoRaw = isset($input['serial_no']) ? trim($input['serial_no']) : '';
            $serialNo = ($serialNoRaw === '' || $serialNoRaw === null) ? null : $serialNoRaw;
            
            $invoiceNoRaw = isset($input['invoice_no']) ? trim($input['invoice_no']) : '';
            $invoiceNo = ($invoiceNoRaw === '' || $invoiceNoRaw === null) ? null : $invoiceNoRaw;
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                $input['client_id'] ?? null,
                $input['tool_name'] ?? '',
                $input['make'] ?? '',
                $input['model'] ?? '',
                $input['version'] ?? '',
                $input['vendor'] ?? '',
                $input['purchase_date'] ?? null,
                $input['expiration_date'] ?? null,
                $input['cost_per_user'] ?? 0,
                $input['total_cost'] ?? 0,
                $input['total_cost_inr'] ?? 0,
                $invoiceNo,
                $serialNo,
                $input['currency_code'] ?? 'INR',
                $input['original_amount'] ?? 0,
                $id
            ]);
            
            $stmt = $this->conn->prepare("SELECT * FROM license_purchases WHERE id = ?");
            $stmt->execute([$id]);
            $license = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$license) {
                Response::notFound('License not found');
            }
            
            Response::success($license, 'License updated successfully');
        } catch (PDOException $e) {
            error_log("Update license error: " . $e->getMessage());
            Response::error('Failed to update license: ' . $e->getMessage());
        }
    }
    
    public function destroy($id) {
        try {
            $sql = "DELETE FROM license_purchases WHERE id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$id]);
            
            if ($stmt->rowCount() === 0) {
                Response::notFound('License not found');
            }
            
            Response::success(null, 'License deleted successfully');
        } catch (PDOException $e) {
            error_log("Delete license error: " . $e->getMessage());
            Response::error('Failed to delete license: ' . $e->getMessage());
        }
    }
    
    public function getNextInvoiceNumber() {
        try {
            $sql = "SELECT invoice_no FROM license_purchases 
                    WHERE invoice_no LIKE 'CYB%' 
                    AND LENGTH(invoice_no) = 7
                    AND SUBSTRING(invoice_no, 4) REGEXP '^[0-9]+$'
                    ORDER BY CAST(SUBSTRING(invoice_no, 4) AS UNSIGNED) DESC 
                    LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $lastInvoice = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($lastInvoice && $lastInvoice['invoice_no']) {
                $lastNumber = intval(substr($lastInvoice['invoice_no'], 3));
                $nextNumber = $lastNumber + 1;
            } else {
                $nextNumber = 1;
            }
            
            $nextInvoiceNo = 'CYB' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
            
            Response::success(['invoice_no' => $nextInvoiceNo], 'Next invoice number generated successfully');
        } catch (PDOException $e) {
            error_log("Get next invoice number error: " . $e->getMessage());
            Response::error('Failed to generate invoice number: ' . $e->getMessage());
        }
    }
}

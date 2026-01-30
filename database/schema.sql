-- ============================================
-- Help Desk Aziendale - Schema Database
-- ============================================

CREATE DATABASE IF NOT EXISTS helpdesk_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE helpdesk_db;

-- ============================================
-- Tabella Utenti
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'operator', 'user') DEFAULT 'user',
    department_id INT,
    avatar VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    email_notifications TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabella Dipartimenti (Personalizzabile)
-- ============================================
CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    email VARCHAR(100),
    color VARCHAR(7) DEFAULT '#007bff',
    icon VARCHAR(50) DEFAULT 'fa-building',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabella Categorie (Personalizzabile)
-- ============================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#28a745',
    icon VARCHAR(50) DEFAULT 'fa-tag',
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

-- ============================================
-- Tabella Priorità (Personalizzabile)
-- ============================================
CREATE TABLE IF NOT EXISTS priorities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#ffc107',
    icon VARCHAR(50) DEFAULT 'fa-flag',
    level INT DEFAULT 1,
    sla_hours INT DEFAULT 24,
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabella Stati Ticket (Personalizzabile)
-- ============================================
CREATE TABLE IF NOT EXISTS statuses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#6c757d',
    icon VARCHAR(50) DEFAULT 'fa-circle',
    is_default TINYINT(1) DEFAULT 0,
    is_closed TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabella Ticket
-- ============================================
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_number VARCHAR(20) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    assigned_to INT,
    department_id INT,
    category_id INT,
    priority_id INT NOT NULL,
    status_id INT NOT NULL,
    subject VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    due_date DATETIME,
    closed_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (priority_id) REFERENCES priorities(id),
    FOREIGN KEY (status_id) REFERENCES statuses(id)
);

-- ============================================
-- Tabella Risposte Ticket
-- ============================================
CREATE TABLE IF NOT EXISTS ticket_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_internal TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- Tabella Allegati
-- ============================================
CREATE TABLE IF NOT EXISTS attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT,
    reply_id INT,
    user_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_type VARCHAR(100),
    file_size INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (reply_id) REFERENCES ticket_replies(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- Tabella Storico Ticket
-- ============================================
CREATE TABLE IF NOT EXISTS ticket_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    old_value TEXT,
    new_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- Tabella Notifiche
-- ============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ticket_id INT,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
);

-- ============================================
-- Tabella Impostazioni (Personalizzabile)
-- ============================================
CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type ENUM('text', 'number', 'boolean', 'color', 'email', 'textarea', 'select') DEFAULT 'text',
    setting_group VARCHAR(50) DEFAULT 'general',
    setting_label VARCHAR(100),
    setting_description TEXT,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabella Campi Personalizzati
-- ============================================
CREATE TABLE IF NOT EXISTS custom_fields (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    field_key VARCHAR(50) NOT NULL UNIQUE,
    field_type ENUM('text', 'textarea', 'number', 'date', 'select', 'checkbox', 'radio') NOT NULL,
    options TEXT,
    is_required TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    applies_to ENUM('ticket', 'user', 'both') DEFAULT 'ticket',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabella Valori Campi Personalizzati
-- ============================================
CREATE TABLE IF NOT EXISTS custom_field_values (
    id INT AUTO_INCREMENT PRIMARY KEY,
    custom_field_id INT NOT NULL,
    entity_type ENUM('ticket', 'user') NOT NULL,
    entity_id INT NOT NULL,
    field_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (custom_field_id) REFERENCES custom_fields(id) ON DELETE CASCADE,
    UNIQUE KEY unique_field_entity (custom_field_id, entity_type, entity_id)
);

-- ============================================
-- Tabella Template Email (Personalizzabile)
-- ============================================
CREATE TABLE IF NOT EXISTS email_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    template_key VARCHAR(50) NOT NULL UNIQUE,
    subject VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    variables TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================
-- Tabella Risposte Predefinite (Personalizzabile)
-- ============================================
CREATE TABLE IF NOT EXISTS canned_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    category_id INT,
    is_active TINYINT(1) DEFAULT 1,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- ============================================
-- Tabella Log Attività
-- ============================================
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================
-- INDICI
-- ============================================
CREATE INDEX idx_tickets_user ON tickets(user_id);
CREATE INDEX idx_tickets_assigned ON tickets(assigned_to);
CREATE INDEX idx_tickets_status ON tickets(status_id);
CREATE INDEX idx_tickets_priority ON tickets(priority_id);
CREATE INDEX idx_tickets_created ON tickets(created_at);
CREATE INDEX idx_replies_ticket ON ticket_replies(ticket_id);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_history_ticket ON ticket_history(ticket_id);

-- ============================================
-- DATI DI DEFAULT
-- ============================================

-- Dipartimenti di default
INSERT INTO departments (name, description, color, icon, sort_order) VALUES
('Supporto Tecnico', 'Assistenza tecnica e risoluzione problemi', '#007bff', 'fa-cogs', 1),
('Commerciale', 'Richieste commerciali e preventivi', '#28a745', 'fa-briefcase', 2),
('Amministrazione', 'Questioni amministrative e fatturazione', '#ffc107', 'fa-file-invoice', 3);

-- Categorie di default
INSERT INTO categories (department_id, name, description, color, icon, sort_order) VALUES
(1, 'Hardware', 'Problemi hardware', '#dc3545', 'fa-desktop', 1),
(1, 'Software', 'Problemi software', '#17a2b8', 'fa-code', 2),
(1, 'Rete', 'Problemi di rete e connettività', '#6610f2', 'fa-network-wired', 3),
(2, 'Preventivo', 'Richiesta preventivo', '#28a745', 'fa-file-alt', 1),
(2, 'Ordine', 'Problemi con ordini', '#fd7e14', 'fa-shopping-cart', 2),
(3, 'Fattura', 'Questioni relative a fatture', '#ffc107', 'fa-receipt', 1);

-- Priorità di default
INSERT INTO priorities (name, description, color, icon, level, sla_hours, sort_order) VALUES
('Bassa', 'Richiesta non urgente', '#28a745', 'fa-arrow-down', 1, 72, 1),
('Media', 'Richiesta con priorità normale', '#ffc107', 'fa-minus', 2, 48, 2),
('Alta', 'Richiesta urgente', '#fd7e14', 'fa-arrow-up', 3, 24, 3),
('Critica', 'Richiesta critica - intervento immediato', '#dc3545', 'fa-exclamation-triangle', 4, 4, 4);

-- Stati di default
INSERT INTO statuses (name, description, color, icon, is_default, is_closed, sort_order) VALUES
('Nuovo', 'Ticket appena creato', '#007bff', 'fa-plus-circle', 1, 0, 1),
('In Lavorazione', 'Ticket in corso di gestione', '#ffc107', 'fa-spinner', 0, 0, 2),
('In Attesa', 'In attesa di risposta del cliente', '#17a2b8', 'fa-clock', 0, 0, 3),
('Risolto', 'Problema risolto', '#28a745', 'fa-check-circle', 0, 1, 4),
('Chiuso', 'Ticket chiuso', '#6c757d', 'fa-times-circle', 0, 1, 5);

-- Impostazioni di default
INSERT INTO settings (setting_key, setting_value, setting_type, setting_group, setting_label, setting_description, sort_order) VALUES
('site_name', 'Help Desk Aziendale', 'text', 'general', 'Nome Sito', 'Nome visualizzato nell\'header', 1),
('site_email', 'support@example.com', 'email', 'general', 'Email Supporto', 'Email principale del supporto', 2),
('site_logo', '', 'text', 'general', 'Logo', 'URL del logo aziendale', 3),
('tickets_per_page', '10', 'number', 'general', 'Ticket per Pagina', 'Numero di ticket visualizzati per pagina', 4),
('allow_registration', '1', 'boolean', 'general', 'Consenti Registrazione', 'Permetti agli utenti di registrarsi', 5),
('default_priority', '2', 'select', 'tickets', 'Priorità Default', 'Priorità assegnata ai nuovi ticket', 1),
('default_status', '1', 'select', 'tickets', 'Stato Default', 'Stato assegnato ai nuovi ticket', 2),
('auto_assign', '0', 'boolean', 'tickets', 'Assegnazione Automatica', 'Assegna automaticamente i ticket agli operatori', 3),
('email_notifications', '1', 'boolean', 'notifications', 'Notifiche Email', 'Abilita invio notifiche via email', 1),
('notify_new_ticket', '1', 'boolean', 'notifications', 'Notifica Nuovo Ticket', 'Notifica quando viene creato un nuovo ticket', 2),
('notify_ticket_reply', '1', 'boolean', 'notifications', 'Notifica Risposta', 'Notifica quando viene aggiunta una risposta', 3),
('notify_status_change', '1', 'boolean', 'notifications', 'Notifica Cambio Stato', 'Notifica quando cambia lo stato del ticket', 4),
('primary_color', '#007bff', 'color', 'appearance', 'Colore Primario', 'Colore principale del tema', 1),
('secondary_color', '#6c757d', 'color', 'appearance', 'Colore Secondario', 'Colore secondario del tema', 2),
('sidebar_color', '#343a40', 'color', 'appearance', 'Colore Sidebar', 'Colore della barra laterale', 3),
('max_file_size', '5', 'number', 'uploads', 'Dimensione Max File (MB)', 'Dimensione massima per file allegati', 1),
('allowed_extensions', 'jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,txt,zip', 'text', 'uploads', 'Estensioni Consentite', 'Estensioni file permesse (separate da virgola)', 2);

-- Template Email di default
INSERT INTO email_templates (name, template_key, subject, body, variables) VALUES
('Nuovo Ticket', 'new_ticket', 'Nuovo Ticket #{ticket_number} - {subject}',
'<h2>Nuovo Ticket Creato</h2>
<p>Gentile {user_name},</p>
<p>Il tuo ticket è stato creato con successo.</p>
<p><strong>Numero Ticket:</strong> #{ticket_number}</p>
<p><strong>Oggetto:</strong> {subject}</p>
<p><strong>Priorità:</strong> {priority}</p>
<p><strong>Descrizione:</strong></p>
<p>{description}</p>
<p>Ti risponderemo il prima possibile.</p>
<p>Cordiali saluti,<br>{site_name}</p>',
'ticket_number,subject,priority,description,user_name,site_name'),

('Risposta Ticket', 'ticket_reply', 'Risposta al Ticket #{ticket_number} - {subject}',
'<h2>Nuova Risposta</h2>
<p>Gentile {user_name},</p>
<p>È stata aggiunta una nuova risposta al tuo ticket.</p>
<p><strong>Numero Ticket:</strong> #{ticket_number}</p>
<p><strong>Oggetto:</strong> {subject}</p>
<p><strong>Risposta:</strong></p>
<p>{reply}</p>
<p>Cordiali saluti,<br>{site_name}</p>',
'ticket_number,subject,reply,user_name,site_name'),

('Cambio Stato', 'status_change', 'Ticket #{ticket_number} - Stato Aggiornato',
'<h2>Stato Ticket Aggiornato</h2>
<p>Gentile {user_name},</p>
<p>Lo stato del tuo ticket è stato aggiornato.</p>
<p><strong>Numero Ticket:</strong> #{ticket_number}</p>
<p><strong>Oggetto:</strong> {subject}</p>
<p><strong>Nuovo Stato:</strong> {new_status}</p>
<p>Cordiali saluti,<br>{site_name}</p>',
'ticket_number,subject,new_status,user_name,site_name');

-- Risposte predefinite di default
INSERT INTO canned_responses (title, content, sort_order) VALUES
('Ringraziamento', 'Grazie per averci contattato. Stiamo analizzando la tua richiesta e ti risponderemo il prima possibile.', 1),
('Richiesta Informazioni', 'Per poter procedere con la tua richiesta, avremmo bisogno di alcune informazioni aggiuntive. Potresti cortesemente fornirci maggiori dettagli?', 2),
('Problema Risolto', 'Siamo lieti di informarti che il problema è stato risolto. Se dovessi avere ulteriori domande, non esitare a contattarci.', 3),
('Chiusura Ticket', 'Il ticket verrà chiuso. Se il problema dovesse ripresentarsi, puoi sempre aprire un nuovo ticket.', 4);

-- Utente Admin di default (password: admin123)
INSERT INTO users (username, email, password, first_name, last_name, role, is_active) VALUES
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'Sistema', 'admin', 1);

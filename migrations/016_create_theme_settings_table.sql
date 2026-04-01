CREATE TABLE theme_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_name VARCHAR(255) NOT NULL UNIQUE,
    setting_value VARCHAR(255) NOT NULL
);

INSERT INTO theme_settings (setting_name, setting_value) VALUES
('primary_color', '#4A90E2'),
('secondary_color', '#50E3C2'),
('text_color', '#333333'),
('background_color', '#F5F5F5'),
('sidebar_bg_color', '#FFFFFF'),
('sidebar_text_color', '#333333'),
('button_bg_color', '#4A90E2'),
('button_text_color', '#FFFFFF');

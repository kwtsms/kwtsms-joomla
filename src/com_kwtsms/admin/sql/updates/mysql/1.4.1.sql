-- Adds the per-status order SMS templates (shipped, cancelled, refunded). Idempotent: same statement as the end of install.mysql.sql.
INSERT IGNORE INTO `#__kwtsms_templates` (`template_key`, `lang`, `title`, `body`, `placeholders`, `enabled`) VALUES
('order_shipped', 'en', 'Order Shipped (English)', 'Hi {customer_name}, your order #{order_id} has been shipped. {shop_name}', '{customer_name},{order_id},{shop_name}', 1),
('order_shipped', 'ar', 'Order Shipped (Arabic)', 'مرحبا {customer_name}، تم شحن طلبك رقم #{order_id}. {shop_name}', '{customer_name},{order_id},{shop_name}', 1),
('order_cancelled', 'en', 'Order Cancelled (English)', 'Hi {customer_name}, your order #{order_id} has been cancelled. {shop_name}', '{customer_name},{order_id},{shop_name}', 1),
('order_cancelled', 'ar', 'Order Cancelled (Arabic)', 'مرحبا {customer_name}، تم إلغاء طلبك رقم #{order_id}. {shop_name}', '{customer_name},{order_id},{shop_name}', 1),
('order_refunded', 'en', 'Order Refunded (English)', 'Hi {customer_name}, your order #{order_id} has been refunded. {shop_name}', '{customer_name},{order_id},{shop_name}', 1),
('order_refunded', 'ar', 'Order Refunded (Arabic)', 'مرحبا {customer_name}، تم استرداد مبلغ طلبك رقم #{order_id}. {shop_name}', '{customer_name},{order_id},{shop_name}', 1);

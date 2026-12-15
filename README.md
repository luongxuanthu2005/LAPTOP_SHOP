# Laptop Shop - Trang quản trị (PHP + MySQL)

## Cài đặt (XAMPP)
1. Giải nén thư mục `laptop-shop` vào `C:\xampp\htdocs\`.
2. Bật Apache và MySQL trong XAMPP Control Panel.
3. Vào http://localhost/phpmyadmin, chọn Import, chọn `database/laptop_shop_full.sql`.
4. Nếu MySQL có mật khẩu, sửa trong `config/database.php`.
5. Mở http://localhost/laptop-shop/admin/login.php

Tài khoản mẫu: admin / password

## Cấu trúc
- config/database.php    kết nối PDO
- includes/functions.php session, CSRF, thông báo, tải ảnh, xử lý lỗi
- admin/                 các trang quản trị
- assets/css/admin.css   giao diện
- assets/images/         ảnh sản phẩm tải lên
- database/              file SQL

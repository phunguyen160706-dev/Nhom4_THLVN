# Hệ Thống Quản Trị Đào Tạo (HTML + CSS + PHP + MySQL)

Dự án web quản trị viên chuẩn môn Lập trình Web, gồm 4 phân hệ chính có menu con (submenu) xổ xuống khi chọn:

1. **Kiểm soát tài khoản** (`modules/tai_khoan.php`): Danh sách, Thêm tài khoản, Cập nhật quyền tài khoản, Xóa tài khoản.
2. **Phân lịch học** (`modules/lich_hoc.php`): Danh sách, Thêm lịch học, Sửa lịch học, Xóa lịch học.
3. **Phân lịch thi** (`modules/lich_thi.php`): Danh sách, Thêm lịch thi, Sửa lịch thi, Xóa lịch thi.
4. **Quản lý điểm** (`modules/quan_ly_diem.php`): Danh sách, Thêm điểm, Sửa điểm, Xóa điểm (tự động tính điểm tổng kết và điểm chữ).

## Hướng dẫn cài đặt nhanh (XAMPP / Laragon)

1. Giải nén thư mục `admin_quan_ly_dao_tao_php` vào `htdocs` (XAMPP) hoặc `www` (Laragon).
2. Mở **phpMyAdmin**, tạo cơ sở dữ liệu hoặc chạy trực tiếp file `database.sql` (file đã có sẵn lệnh `CREATE DATABASE quan_ly_dao_tao`).
3. Kiểm tra cấu hình kết nối tại `config/db.php` (mặc định: `localhost`, user `root`, mật khẩu rỗng).
4. Truy cập trình duyệt: `http://localhost/admin_quan_ly_dao_tao_php/index.php`.

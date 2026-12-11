CREATE DATABASE IF NOT EXISTS QuanLyDaoTao
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE QuanLyDaoTao;

CREATE TABLE IF NOT EXISTS NganhHoc (
    MaNganh VARCHAR(20) PRIMARY KEY,
    TenNganh VARCHAR(120) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS TaiKhoan (
    MaTK INT AUTO_INCREMENT PRIMARY KEY,
    TenDangNhap VARCHAR(50) NOT NULL UNIQUE,
    MatKhauTK VARCHAR(255) NOT NULL,
    VaiTro ENUM('Admin','SinhVien') NOT NULL DEFAULT 'SinhVien',
    TrangThai ENUM('HoatDong', 'BiKhoa') NOT NULL DEFAULT 'HoatDong'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS SinhVien (
    MaSV VARCHAR(20) PRIMARY KEY,
    HoTen VARCHAR(100) NOT NULL,
    MaNganh VARCHAR(20) NOT NULL,
    MaTK INT UNIQUE,
    CONSTRAINT fk_sv_nganh FOREIGN KEY (MaNganh) REFERENCES NganhHoc(MaNganh),
    CONSTRAINT fk_sv_tk FOREIGN KEY (MaTK) REFERENCES TaiKhoan(MaTK)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS HocPhan (
    MaHP VARCHAR(20) PRIMARY KEY,
    TenHP VARCHAR(150) NOT NULL,
    SoTinChi INT NOT NULL,
    MaNganh VARCHAR(20) NOT NULL,
    CONSTRAINT fk_hp_nganh FOREIGN KEY (MaNganh) REFERENCES NganhHoc(MaNganh)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS LopHocPhan (
    MaLHP VARCHAR(20) PRIMARY KEY,
    MaHP VARCHAR(20) NOT NULL,
    HocKy VARCHAR(20) NOT NULL,
    NamHoc VARCHAR(20) NOT NULL,
    SiSoToiDa INT NOT NULL DEFAULT 60,
    CONSTRAINT fk_lhp_hp FOREIGN KEY (MaHP) REFERENCES HocPhan(MaHP)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS DangKyHocPhan (
    MaDK INT AUTO_INCREMENT PRIMARY KEY,
    MaSV VARCHAR(20) NOT NULL,
    MaLHP VARCHAR(20) NOT NULL,
    NgayDangKy DATE NOT NULL,
    TrangThai VARCHAR(30) NOT NULL DEFAULT 'DaDangKy',
    CONSTRAINT fk_dk_sv FOREIGN KEY (MaSV) REFERENCES SinhVien(MaSV),
    CONSTRAINT fk_dk_lhp FOREIGN KEY (MaLHP) REFERENCES LopHocPhan(MaLHP)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ThoiKhoaBieu (
    MaLichHoc INT AUTO_INCREMENT PRIMARY KEY,
    MaLHP VARCHAR(20) NOT NULL,
    Thu VARCHAR(20) NOT NULL,
    TietBatDau INT NOT NULL,
    SoTiet INT NOT NULL,
    GioBatDau TIME NOT NULL,
    GioKetThuc TIME NOT NULL,
    PhongHoc VARCHAR(30) NOT NULL,
    CONSTRAINT fk_lh_lhp FOREIGN KEY (MaLHP) REFERENCES LopHocPhan(MaLHP)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS LichThi (
    MaLichThi INT AUTO_INCREMENT PRIMARY KEY,
    MaLHP VARCHAR(20) NOT NULL,
    NgayThi DATE NOT NULL,
    GioBatDau TIME NOT NULL,
    GioKetThuc TIME NOT NULL,
    PhongThi VARCHAR(30) NOT NULL,
    HinhThucThi VARCHAR(80) NOT NULL,
    CONSTRAINT fk_lt_lhp FOREIGN KEY (MaLHP) REFERENCES LopHocPhan(MaLHP)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Diem (
    MaDiem INT AUTO_INCREMENT PRIMARY KEY,
    MaDK INT NOT NULL UNIQUE,
    DiemQuaTrinh DECIMAL(4,2) DEFAULT 0.00,
    DiemThi DECIMAL(4,2) DEFAULT 0.00,
    DiemTongKet DECIMAL(4,2) DEFAULT 0.00,
    KetQua VARCHAR(20) DEFAULT 'ChuaDat',
    TrangThaiCongBo VARCHAR(30) DEFAULT 'ChuaCongBo',
    CONSTRAINT fk_diem_dk FOREIGN KEY (MaDK) REFERENCES DangKyHocPhan(MaDK)
) ENGINE=InnoDB;

-- 1. NganhHoc
INSERT INTO NganhHoc (MaNganh, TenNganh) VALUES
('CNTT', 'Công nghệ thông tin'),
('KTPM', 'Kỹ thuật phần mềm'),
('HTTT', 'Hệ thống thông tin'),
('KHMT', 'Khoa học máy tính'),
('ATTT', 'An toàn thông tin'),
('MMT', 'Mạng máy tính và truyền thông dữ liệu'),
('SPTH', 'Sư phạm Tin học');

-- 2. TaiKhoan (MaTK 1..15)
INSERT INTO TaiKhoan (TenDangNhap, MatKhauTK, VaiTro, TrangThai) VALUES
('admin01', 'ad1234', 'Admin', 'HoatDong'),
('admin02', 'ad1122', 'Admin', 'HoatDong'),
('4551050001', '1234', 'SinhVien', 'HoatDong'),
('4551050002', '2345', 'SinhVien', 'HoatDong'),
('4551050003', '3456', 'SinhVien', 'HoatDong'),
('4551050004', '4567', 'SinhVien', 'HoatDong'),
('4551050005', '5678', 'SinhVien', 'BiKhoa'),
('4551050006', '6789', 'SinhVien', 'HoatDong'),
('4551050007', '7890', 'SinhVien', 'HoatDong'),
('4551050008', '1122', 'SinhVien', 'HoatDong'),
('4551050009', '2233', 'SinhVien', 'HoatDong'),
('4551050010', '3344', 'SinhVien', 'HoatDong'),
('sv_4551050011', '4455', 'SinhVien', 'HoatDong'),
('sv_4551050012', '123456', 'SinhVien', 'HoatDong'),
('sv_4551050013', 'abc123', 'SinhVien', 'BiKhoa');

-- 3. SinhVien (10 sinh viên khớp MaTK 3..12)
INSERT INTO SinhVien (MaSV, HoTen, MaNganh, MaTK) VALUES
('4551050001', 'Nguyễn Văn An', 'CNTT', 3),
('4551050002', 'Trần Thị Bình', 'KTPM', 4),
('4551050003', 'Lê Hoàng Cường', 'HTTT', 5),
('4551050004', 'Phạm Thu Dung', 'KHMT', 6),
('4551050005', 'Hoàng Minh Đức', 'ATTT', 7),
('4551050006', 'Võ Thị Ngọc Mai', 'CNTT', 8),
('4551050007', 'Đặng Quốc Bảo', 'KTPM', 9),
('4551050008', 'Bùi Khánh Linh', 'HTTT', 10),
('4551050009', 'Đỗ Tuấn Kiệt', 'KHMT', 11),
('4551050010', 'Ngô Phương Thảo', 'ATTT', 12);

-- 4. HocPhan
INSERT INTO HocPhan (MaHP, TenHP, SoTinChi, MaNganh) VALUES
('CNTT101', 'Nhập môn lập trình', 3, 'CNTT'),
('CNTT102', 'Cấu trúc dữ liệu và giải thuật', 4, 'CNTT'),
('CNTT201', 'Cơ sở dữ liệu', 3, 'CNTT'),
('KTPM201', 'Phân tích thiết kế hệ thống', 3, 'KTPM'),
('HTTT201', 'Hệ quản trị cơ sở dữ liệu', 3, 'HTTT'),
('KHMT201', 'Trí tuệ nhân tạo', 3, 'KHMT'),
('ATTT201', 'An toàn thông tin cơ sở', 3, 'ATTT');

-- 5. LopHocPhan
INSERT INTO LopHocPhan (MaLHP, MaHP, HocKy, NamHoc, SiSoToiDa) VALUES
('LHP01', 'CNTT101', 'HK1', '2026-2027', 60),
('LHP02', 'CNTT102', 'HK1', '2026-2027', 60),
('LHP03', 'CNTT201', 'HK1', '2026-2027', 60),
('LHP04', 'KTPM201', 'HK1', '2026-2027', 55),
('LHP05', 'HTTT201', 'HK1', '2026-2027', 60),
('LHP06', 'KHMT201', 'HK1', '2026-2027', 60),
('LHP07', 'ATTT201', 'HK1', '2026-2027', 55);

-- 6. DangKyHocPhan (MaDK 1..10)
INSERT INTO DangKyHocPhan (MaSV, MaLHP, NgayDangKy, TrangThai) VALUES
('4551050001', 'LHP01', '2026-08-15', 'DaDangKy'),
('4551050002', 'LHP02', '2026-08-15', 'DaDangKy'),
('4551050003', 'LHP03', '2026-08-16', 'DaDangKy'),
('4551050004', 'LHP04', '2026-08-16', 'DaDangKy'),
('4551050005', 'LHP05', '2026-08-17', 'DaDangKy'),
('4551050006', 'LHP06', '2026-08-17', 'DaDangKy'),
('4551050007', 'LHP07', '2026-08-18', 'DaDangKy'),
('4551050008', 'LHP01', '2026-08-18', 'DaDangKy'),
('4551050009', 'LHP02', '2026-08-19', 'DaDangKy'),
('4551050010', 'LHP03', '2026-08-19', 'DaDangKy');

-- 7. ThoiKhoaBieu
INSERT INTO ThoiKhoaBieu (MaLHP, Thu, TietBatDau, SoTiet, GioBatDau, GioKetThuc, PhongHoc) VALUES
('LHP01', 'Thứ 2', 1, 3, '07:00:00', '09:30:00', 'A1-201'),
('LHP02', 'Thứ 2', 6, 3, '13:00:00', '15:30:00', 'A1-202'),
('LHP03', 'Thứ 3', 1, 3, '07:00:00', '09:30:00', 'A2-101'),
('LHP04', 'Thứ 4', 1, 3, '07:00:00', '09:30:00', 'B1-202'),
('LHP05', 'Thứ 5', 1, 3, '07:00:00', '09:30:00', 'A1-405'),
('LHP06', 'Thứ 6', 1, 3, '07:00:00', '09:30:00', 'B2-104'),
('LHP07', 'Thứ 7', 1, 3, '07:00:00', '09:30:00', 'C1-102');

-- 8. LichThi
INSERT INTO LichThi (MaLHP, NgayThi, GioBatDau, GioKetThuc, PhongThi, HinhThucThi) VALUES
('LHP01', '2026-12-15', '07:30:00', '09:00:00', 'PM-01', 'Thực hành máy tính'),
('LHP02', '2026-12-16', '07:30:00', '09:30:00', 'A1-201', 'Tự luận'),
('LHP03', '2026-12-17', '13:30:00', '15:00:00', 'PM-02', 'Thực hành máy tính'),
('LHP04', '2026-12-18', '07:30:00', '09:30:00', 'A2-105', 'Trắc nghiệm'),
('LHP05', '2026-12-19', '07:30:00', '09:00:00', 'A2-201', 'Tự luận'),
('LHP06', '2026-12-20', '13:30:00', '15:30:00', 'C1-102', 'Tự luận'),
('LHP07', '2026-12-21', '07:30:00', '09:00:00', 'PM-03', 'Thực hành máy tính');

-- 9. Diem (MaDK 1..10)
INSERT INTO Diem (MaDK, DiemQuaTrinh, DiemThi, DiemTongKet, KetQua, TrangThaiCongBo) VALUES
(1, 8.50, 8.00, 8.20, 'Dat', 'DaCongBo'),
(2, 9.00, 8.50, 8.70, 'Dat', 'DaCongBo'),
(3, 7.50, 7.00, 7.20, 'Dat', 'DaCongBo'),
(4, 8.00, 8.50, 8.30, 'Dat', 'DaCongBo'),
(5, 6.50, 6.00, 6.20, 'Dat', 'DaCongBo'),
(6, 7.00, 5.50, 6.00, 'Dat', 'DaCongBo'),
(7, 5.00, 3.50, 4.10, 'Dat', 'DaCongBo'),
(8, 4.00, 3.00, 3.40, 'ChuaDat', 'DaCongBo'),
(9, 8.50, 7.50, 7.90, 'Dat', 'ChuaCongBo'),
(10, 7.00, 8.00, 7.60, 'Dat', 'DaCongBo');

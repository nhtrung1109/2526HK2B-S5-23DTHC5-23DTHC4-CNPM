import tkinter as tk

class LayoutManager:
    @staticmethod
    def create_header(container, title_text, role_text=None, logout_command=None):
        """Header chuyên nghiệp thanh lịch tích hợp thanh điều hướng"""
        header_frame = tk.Frame(container, bg="#0d9488", height=65)
        header_frame.pack(fill="x", side="top")
        header_frame.pack_propagate(False)
        
        # Tiêu đề ứng dụng bên trái
        lbl_title = tk.Label(header_frame, text=title_text, font=("Segoe UI", 13, "bold"), fg="#ffffff", bg="#0d9488")
        lbl_title.pack(side="left", padx=20)
        
        # Nếu có thông tin đăng nhập (Admin/User), hiển thị nút đăng xuất bên phải
        if role_text:
            right_frame = tk.Frame(header_frame, bg="#0d9488")
            right_frame.pack(side="right", padx=15)
            
            lbl_user = tk.Label(right_frame, text=role_text, font=("Segoe UI", 10, "italic"), fg="#ccfbf1", bg="#0d9488")
            lbl_user.pack(side="left", padx=10)
            
            if logout_command:
                btn_logout = tk.Button(right_frame, text="🚪 Đăng Xuất", font=("Segoe UI", 9, "bold"),
                                       bg="#b91c1c", fg="#ffffff", activebackground="#991b1b", activeforeground="#ffffff",
                                       relief="flat", cursor="hand2", padx=8, pady=3, command=logout_command)
                btn_logout.pack(side="right")

    @staticmethod
    def create_footer(container):
        """Footer chuyên nghiệp chứa các khuyến cáo y tế và bản quyền"""
        footer_frame = tk.Frame(container, bg="#1e293b", height=45)
        footer_frame.pack(fill="x", side="bottom")
        footer_frame.pack_propagate(False)
        
        # SỬA Ở ĐÂY: Xóa "linespacing=3" vì không tồn tại trong tk.Label
        lbl_info = tk.Label(footer_frame, 
                            text="⚠️ Khuyến cáo: Hệ thống hỗ trợ ra quyết định lâm sàng. Không thay thế chỉ định của bác sĩ chuyên khoa.\n© 2026 PharmaSupport - Hệ Thống Chuyên Gia Tích Hợp", 
                            font=("Segoe UI", 8), 
                            fg="#94a3b8", 
                            bg="#1e293b", 
                            justify="center") 
        lbl_info.pack(expand=True)
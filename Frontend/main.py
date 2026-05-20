import tkinter as tk
from components.auth_screens import AuthScreens
from components.layouts import LayoutManager

class MainApplication:
    def __init__(self, root):
        self.root = root
        self.root.geometry("450x650")
        self.root.resizable(False, False)
        
        self.current_user = None
        self.current_role = None
        
        # Khởi tạo module phân quyền màn hình
        self.auth_module = AuthScreens(self)
        self.auth_module.render_login()

    def clear_screen(self):
        for widget in self.root.winfo_children():
            widget.destroy()

    def show_dashboard(self):
        """Màn hình nghiệp vụ chính sau đăng nhập (Ví dụ hiển thị Header có tên User)"""
        self.clear_screen()
        
        main_container = tk.Frame(self.root, bg="#f8fafc")
        main_container.pack(fill="both", expand=True)
        
        # Hiển thị Header Chuyên nghiệp kèm Tên và Quyền hạn thực tế lấy từ SQL Server
        LayoutManager.create_header(
            container=main_container,
            title_text="🏥 PHARMASUPPORT WORKSPACE",
            role_text=f"Tài khoản: {self.current_user} ({self.current_role})",
            logout_command=self.auth_module.render_login
        )
        
        # Vùng hiển thị nội dung chức năng của User/Admin
        content_frame = tk.Frame(main_container, bg="#ffffff", padx=20, pady=20)
        content_frame.pack(fill="both", expand=True, padx=15, pady=15)
        
        if self.current_role == "Admin":
            tk.Label(content_frame, text="⚙️ KHU VỰC CẬP NHẬT DỮ LIỆU BỆNH LÝ", font=("Segoe UI", 12, "bold"), fg="#b91c1c", bg="#ffffff").pack(pady=10)
            # Thêm các ô nhập dữ liệu của admin ở đây...
        else:
            tk.Label(content_frame, text="🔍 KHU VỰC PHÂN TÍCH TRIỆU CHỨNG LÂM SÀNG", font=("Segoe UI", 12, "bold"), fg="#0d9488", bg="#ffffff").pack(pady=10)
            # Thêm các chức năng tra cứu của user ở đây...

        LayoutManager.create_footer(main_container)

if __name__ == "__main__":
    root = tk.Tk()
    app = MainApplication(root)
    root.mainloop()
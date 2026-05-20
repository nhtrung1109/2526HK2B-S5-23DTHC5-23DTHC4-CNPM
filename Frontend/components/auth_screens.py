import tkinter as tk
from tkinter import messagebox
import requests
from components.layouts import LayoutManager

API_AUTH = "http://localhost:5254i/auth"

class AuthScreens:
    def __init__(self, app_instance):
        self.app = app_instance # Gắn với thực thể ứng dụng chính để điều hướng màn hình

    def render_login(self):
        self.app.clear_screen()
        self.app.root.title("PharmaSupport - Đăng Nhập")
        
        # Thiết lập nền trơn hoặc ảnh nền
        main_container = tk.Frame(self.app.root, bg="#f0fdfa")
        main_container.pack(fill="both", expand=True)
        
        # 1. Gọi Header từ Layout chung
        LayoutManager.create_header(main_container, "💊 PHARMASUPPORT SYSTEM")
        
        # Form Thẻ Trắng (Card layout)
        form_frame = tk.Frame(main_container, bg="#ffffff", padx=30, pady=25, bd=1, relief="solid", highlightthickness=0)
        form_frame.place(relx=0.5, rely=0.48, anchor="center", width=380, height=360)
        
        tk.Label(form_frame, text="HỆ THỐNG ĐĂNG NHẬP", font=("Segoe UI", 15, "bold"), fg="#0f766e", bg="#ffffff").pack(pady=(0, 15))
        
        # Ô nhập Username
        tk.Label(form_frame, text="Tài khoản:", font=("Segoe UI", 10, "bold"), fg="#475569", bg="#ffffff").pack(anchor="w", pady=(5, 2))
        ent_user = tk.Entry(form_frame, font=("Segoe UI", 11), bg="#f8fafc", relief="solid", bd=1)
        ent_user.pack(fill="x", ipady=5)
        
        # Ô nhập Password
        tk.Label(form_frame, text="Mật khẩu:", font=("Segoe UI", 10, "bold"), fg="#475569", bg="#ffffff").pack(anchor="w", pady=(10, 2))
        ent_pass = tk.Entry(form_frame, font=("Segoe UI", 11), bg="#f8fafc", show="*", relief="solid", bd=1)
        ent_pass.pack(fill="x", ipady=5)
        
        def login_trigger():
            u, p = ent_user.get().strip(), ent_pass.get().strip()
            if not u or not p:
                messagebox.showwarning("Chú ý", "Vui lòng nhập đủ thông tin!")
                return
            try:
                res = requests.post(f"{API_AUTH}/login", json={"Username": u, "Password": p}, timeout=5)
                if res.status_code == 200:
                    data = res.json()
                    self.app.current_user = data["username"]
                    self.app.current_role = data["role"]
                    messagebox.showinfo("Thành công", f"Đăng nhập quyền: {self.app.current_role}")
                    self.app.show_dashboard()
                else:
                    messagebox.showerror("Lỗi", "Sai tài khoản hoặc mật khẩu!")
            except:
                messagebox.showerror("Lỗi", "Không kết nối được tới Backend C#!")

        # Nút hành động
        btn_login = tk.Button(form_frame, text="ĐĂNG NHẬP HỆ THỐNG", font=("Segoe UI", 11, "bold"), 
                              bg="#0d9488", fg="#ffffff", relief="flat", cursor="hand2", command=login_trigger)
        btn_login.pack(fill="x", pady=20, ipady=4)
        
        # Chuyển trang đăng ký
        btn_switch = tk.Button(form_frame, text="Chưa có tài khoản? Đăng ký online tại đây", 
                               font=("Segoe UI", 9, "underline"), fg="#0d9488", bg="#ffffff", bd=0, cursor="hand2",
                               command=self.render_register)
        btn_switch.pack()

        # 2. Gọi Footer từ Layout chung
        LayoutManager.create_footer(main_container)

    def render_register(self):
        self.app.clear_screen()
        self.app.root.title("PharmaSupport - Đăng Ký Tài Khoản")
        
        main_container = tk.Frame(self.app.root, bg="#f0fdfa")
        main_container.pack(fill="both", expand=True)
        
        LayoutManager.create_header(main_container, "📝 REGISTER USER ONLINE")
        
        form_frame = tk.Frame(main_container, bg="#ffffff", padx=30, pady=25, bd=1, relief="solid")
        form_frame.place(relx=0.5, rely=0.48, anchor="center", width=380, height=340)
        
        tk.Label(form_frame, text="ĐĂNG KÝ NGƯỜI DÙNG", font=("Segoe UI", 14, "bold"), fg="#14b8a6", bg="#ffffff").pack(pady=(0, 15))
        
        tk.Label(form_frame, text="Tên tài khoản mới:", font=("Segoe UI", 10, "bold"), fg="#475569", bg="#ffffff").pack(anchor="w", pady=(5, 2))
        ent_reg_user = tk.Entry(form_frame, font=("Segoe UI", 11), bg="#f8fafc", relief="solid", bd=1)
        ent_reg_user.pack(fill="x", ipady=5)
        
        tk.Label(form_frame, text="Mật khẩu mong muốn:", font=("Segoe UI", 10, "bold"), fg="#475569", bg="#ffffff").pack(anchor="w", pady=(10, 2))
        ent_reg_pass = tk.Entry(form_frame, font=("Segoe UI", 11), bg="#f8fafc", show="*", relief="solid", bd=1)
        ent_reg_pass.pack(fill="x", ipady=5)
        
        def register_trigger():
            u, p = ent_reg_user.get().strip(), ent_reg_pass.get().strip()
            if not u or not p: return
            try:
                res = requests.post(f"{API_AUTH}/register", json={"Username": u, "Password": p}, timeout=5)
                if res.status_code == 200:
                    messagebox.showinfo("Thành công", "Đăng ký thành công! Tài khoản tự động nhận vai trò Người dùng.")
                    self.render_login()
                else:
                    messagebox.showerror("Thất bại", "Tài khoản đã tồn tại hệ thống!")
            except:
                messagebox.showerror("Lỗi", "Lỗi đường truyền kết nối database!")

        btn_reg = tk.Button(form_frame, text="TẠO TÀI KHOẢN NGAY", font=("Segoe UI", 11, "bold"), 
                            bg="#14b8a6", fg="#ffffff", relief="flat", cursor="hand2", command=register_trigger)
        btn_reg.pack(fill="x", pady=20, ipady=4)
        
        btn_back = tk.Button(form_frame, text="⬅️ Quay lại Đăng nhập", font=("Segoe UI", 9, "bold"), fg="#64748b", bg="#ffffff", bd=0, command=self.render_login)
        btn_back.pack()
        
        LayoutManager.create_footer(main_container)
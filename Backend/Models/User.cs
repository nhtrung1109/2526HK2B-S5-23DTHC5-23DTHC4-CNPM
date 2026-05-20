using System.ComponentModel.DataAnnotations;

namespace Backend // Đổi từ Backend.Models về Backend để tránh lỗi nhận diện chéo
{
    public class User
    {
        [Key]
        public int Id { get; set; }

        [Required]
        [StringLength(50)]
        public string Username { get; set; } = default!;

        [Required]
        [StringLength(100)]
        public string Password { get; set; } = default!;

        [Required]
        public string Role { get; set; } = "User"; 
    }
}
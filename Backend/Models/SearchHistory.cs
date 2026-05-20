using System.ComponentModel.DataAnnotations;

namespace Backend
{
    public class SearchHistory
    {
        [Key]
        public int Id { get; set; }

        [Required]
        public string Username { get; set; } = default!;

        [Required]
        public string SearchQuery { get; set; } = default!;

        public string MatchedDisease { get; set; } = "Không tìm thấy";

        public DateTime SearchedAt { get; set; } = DateTime.Now;
    }
}
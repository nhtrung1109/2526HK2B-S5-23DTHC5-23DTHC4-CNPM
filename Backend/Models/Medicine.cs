using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace Backend 
{
    public class Medicine 
    {
        [Key] public int Id { get; set; }
        [Required] [StringLength(200)] public string Name { get; set; } = default!;
        [Required] public string Dosage { get; set; } = default!;
        public string ImageUrl { get; set; } = default!;
        public int DiseaseId { get; set; }
        [ForeignKey("DiseaseId")] public Disease Disease { get; set; } = default!;
    }
}
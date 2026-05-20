using System.ComponentModel.DataAnnotations;
using System.ComponentModel.DataAnnotations.Schema;

namespace Backend 
{
    public class Symptom 
    {
        [Key] public int Id { get; set; }
        [Required] [StringLength(100)] public string Keyword { get; set; } = default!;
        public int DiseaseId { get; set; }
        [ForeignKey("DiseaseId")] public Disease Disease { get; set; } = default!;
    }
}

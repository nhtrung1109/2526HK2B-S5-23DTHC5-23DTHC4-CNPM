using System.ComponentModel.DataAnnotations;

namespace Backend 
{
    public class Disease 
    {
        [Key] public int Id { get; set; }
        [Required] [StringLength(250)] public string Name { get; set; } = default!;
        [Required] public string Description { get; set; } = default!;
        public ICollection<Symptom> Symptoms { get; set; } = new List<Symptom>();
        public ICollection<Medicine> Medicines { get; set; } = new List<Medicine>();
    }
}
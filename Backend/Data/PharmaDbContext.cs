using Microsoft.EntityFrameworkCore;

namespace Backend // Đưa về chung namespace cha với các file trên
{
    public class PharmaDbContext : DbContext
    {
        public PharmaDbContext(DbContextOptions<PharmaDbContext> options) : base(options) { }

        public DbSet<User> Users { get; set; }
        public DbSet<Disease> Diseases { get; set; }
        public DbSet<Symptom> Symptoms { get; set; }
        public DbSet<Medicine> Medicines { get; set; }
        public DbSet<SearchHistory> SearchHistories { get; set; }

        protected override void OnModelCreating(ModelBuilder modelBuilder)
        {
            base.OnModelCreating(modelBuilder);

            modelBuilder.Entity<User>().HasData(
                new User { Id = 1, Username = "admin", Password = "admin123", Role = "Admin" }
            );

            modelBuilder.Entity<Disease>().HasData(
                new Disease { Id = 1, Name = "Sốt Siêu Vi Lâm Sàng", Description = "Thân nhiệt cao trên 38.5°C, mệt mỏi toàn thân." }
            );

            modelBuilder.Entity<Symptom>().HasData(
                new Symptom { Id = 1, Keyword = "sốt", DiseaseId = 1 },
                new Symptom { Id = 2, Keyword = "sot", DiseaseId = 1 }
            );

            modelBuilder.Entity<Medicine>().HasData(
                new Medicine { Id = 1, Name = "Panadol Extra", Dosage = "Uống 1 viên khi sốt cao.", ImageUrl = "", DiseaseId = 1 }
            );
        }
    }
}
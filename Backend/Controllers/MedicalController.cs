using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace Backend.Controllers
{
    [ApiController]
    [Route("api/[controller]")]
    public class MedicalController : ControllerBase
    {
        private readonly PharmaDbContext _context;

        public MedicalController(PharmaDbContext context)
        {
            _context = context;
        }

        [HttpPost("add")]
        public async Task<IActionResult> AddDisease([FromBody] Disease newDisease)
        {
            if (newDisease == null) return BadRequest(new { message = "Dữ liệu trống!" });

            _context.Diseases.Add(newDisease);
            await _context.SaveChangesAsync();

            return Ok(new { message = "Đã thêm dữ liệu bệnh lý thành công!" });
        }

        [HttpGet("search")]
        public async Task<IActionResult> Search([FromQuery] string query, [FromQuery] string username)
        {
            if (string.IsNullOrWhiteSpace(query)) return BadRequest(new { message = "Triệu chứng trống!" });

            string cleanQuery = query.ToLower().Trim();
            
            var disease = await _context.Diseases
                .Include(d => d.Symptoms)
                .Include(d => d.Medicines)
                .FirstOrDefaultAsync(d => d.Symptoms.Any(s => cleanQuery.Contains(s.Keyword) || s.Keyword.Contains(cleanQuery)));

            var history = new SearchHistory
            {
                Username = string.IsNullOrEmpty(username) ? "GUEST" : username,
                SearchQuery = query,
                MatchedDisease = disease != null ? disease.Name : "Không tìm thấy"
            };
            _context.SearchHistories.Add(history);
            await _context.SaveChangesAsync();

            if (disease == null) return NotFound(new { message = "Không tìm thấy bệnh!" });
            return Ok(disease);
        }

        [HttpGet("history")]
        public async Task<IActionResult> GetHistory([FromQuery] string username)
        {
            var list = await _context.SearchHistories
                .Where(h => h.Username == username)
                .OrderByDescending(h => h.SearchedAt)
                .ToListAsync();
            return Ok(list);
        }
    }
}
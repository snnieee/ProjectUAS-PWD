function setMsg(el, text, type) {
  if (!el) return;
  el.textContent = text || "";
  el.classList.remove("ok", "err");
  if (type === "ok") el.classList.add("ok");
  if (type === "err") el.classList.add("err");
}

function toDateTimeText(value) {
  return typeof value === "string" ? value : "";
}

function createFeedbackCard(data) {
  const article = document.createElement("article");
  article.className = "fb";

  const top = document.createElement("div");
  top.className = "fbTop";

  const emo = document.createElement("div");
  emo.className = "fbEmoji";
  emo.setAttribute("aria-hidden", "true");
  emo.textContent = data.emoji || "";

  const stars = document.createElement("div");
  stars.className = "fbStars";
  const rating = Number(data.rating || 0);
  stars.setAttribute("aria-label", `Rating ${rating} dari 5`);
  stars.textContent = Array.from({ length: 5 }, (_, i) => (i + 1 <= rating ? "★" : "☆")).join("");

  top.appendChild(emo);
  top.appendChild(stars);

  const comment = document.createElement("p");
  comment.className = "fbComment";
  comment.textContent = data.comment || "";

  const time = document.createElement("time");
  time.className = "fbTime";
  const dt = toDateTimeText(data.created_at);
  time.setAttribute("datetime", dt);
  time.textContent = dt;

  article.appendChild(top);
  article.appendChild(comment);
  article.appendChild(time);
  return article;
}

function initIndex() {
  const form = document.getElementById("feedbackForm");
  const msg = document.getElementById("formMsg");
  const wall = document.getElementById("moodWall");
  const commentEl = document.getElementById("comment");
  const charHint = document.getElementById("charHint");

  const updateCharHint = () => {
    const len = (commentEl.value || "").length;
    if (charHint) charHint.textContent = `${len}/200`;
  };
  if (commentEl) {
    updateCharHint();
    commentEl.addEventListener("input", updateCharHint);
  }

  const validate = () => {
    const rating = form.querySelector('input[name="rating"]:checked')?.value;
    const emoji = form.querySelector('input[name="emoji"]:checked')?.value;
    const comment = (commentEl.value || "").trim();

    if (!rating) return { ok: false, message: "Rating wajib dipilih (1–5)." };
    if (!emoji) return { ok: false, message: "Emoji mood wajib dipilih." };
    if (!comment) return { ok: false, message: "Komentar wajib diisi." };
    if (comment.length > 200) return { ok: false, message: "Komentar maksimal 200 karakter." };
    return { ok: true };
  };

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    setMsg(msg, "", "");

    const v = validate();
    if (!v.ok) {
      setMsg(msg, v.message, "err");
      return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    setMsg(msg, "Mengirim...", "");

    try {
      const fd = new FormData(form);
      fd.set("comment", (commentEl.value || "").trim());

      const res = await fetch("api/store_feedback.php", { method: "POST", body: fd });
      const json = await res.json().catch(() => null);

      if (!res.ok || !json || !json.ok) {
        const m = (json && json.message) ? json.message : "Gagal mengirim feedback.";
        setMsg(msg, m, "err");
        return;
      }

      setMsg(msg, json.message || "Berhasil.", "ok");
      form.reset();
      updateCharHint();

      const data = json.data || {};
      const card = createFeedbackCard(data);
      const empty = wall.querySelector(".empty");
      if (empty) empty.remove();
      wall.prepend(card);
    } catch (err) {
      setMsg(msg, "Terjadi error koneksi.", "err");
    } finally {
      submitBtn.disabled = false;
    }
  });
}

function initAdminCharts() {
  const agg = window.__AGG__;
  if (!agg || !window.Chart) return;

  // Global defaults for aesthetic
  Chart.defaults.color = "#aab7d6";
  Chart.defaults.font.family = "ui-sans-serif, system-ui, sans-serif";
  Chart.defaults.borderColor = "rgba(232, 238, 252, 0.08)";

  const labels = agg.emojiLabels || [];
  const counts = agg.emojiCounts || [];

  // Map emojis to colors: 😊=Green, 😐=Yellow, 😢=Blue, 😡=Red
  const colorMap = {
    '😊': 'rgba(74, 222, 128, 0.8)', // Green-400
    '😐': 'rgba(250, 204, 21, 0.8)',  // Yellow-400
    '😢': 'rgba(96, 165, 250, 0.8)',  // Blue-400
    '😡': 'rgba(248, 113, 113, 0.8)'  // Red-400
  };
  const bgColors = labels.map(l => colorMap[l] || 'rgba(122, 162, 255, 0.5)');
  
  // Helper to get current filter params
  const getQueryParams = () => {
    const params = new URLSearchParams(window.location.search);
    return params.toString(); // e.g. "date=2024-01-01&rating=5"
  };

  // --- BAR CHART ---
  let barChart = null;
  const barEl = document.getElementById("emojiChart");
  if (barEl) {
    barChart = new Chart(barEl, {
      type: "bar",
      data: {
        labels,
        datasets: [{
          label: "Jumlah",
          data: counts,
          backgroundColor: bgColors,
          borderRadius: 6,
          borderSkipped: false,
          barThickness: 'flex',
          maxBarThickness: 40
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { 
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1e293b',
                titleColor: '#e2e8f0',
                bodyColor: '#e2e8f0',
                padding: 10,
                cornerRadius: 8,
                displayColors: false
            }
        },
        scales: {
          y: { 
            beginAtZero: true, 
            ticks: { precision: 0 },
            grid: { display: true, color: 'rgba(255,255,255,0.03)' },
            border: { display: false }
          },
          x: {
            grid: { display: false },
            border: { display: false }
          }
        },
      },
    });
  }

  // --- TREND CHART (NEW) ---
  let trendChart = null;
  const trendEl = document.getElementById("trendChart");
  if (trendEl) {
    trendChart = new Chart(trendEl, {
      type: "line",
      data: {
        labels: [], // Will be populated by update
        datasets: [{
          label: "Jumlah Feedback",
          data: [],
          borderColor: "#7aa2ff",
          backgroundColor: "rgba(122, 162, 255, 0.15)",
          borderWidth: 2,
          tension: 0.3,
          fill: true,
          pointBackgroundColor: "#7aa2ff",
          pointBorderColor: "#fff",
          pointRadius: 4,
          pointHoverRadius: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { 
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1e293b',
                titleColor: '#e2e8f0',
                bodyColor: '#e2e8f0',
                padding: 10,
                cornerRadius: 8
            }
        },
        scales: {
            y: { 
                beginAtZero: true, 
                ticks: { precision: 0 },
                grid: { display: true, color: 'rgba(255,255,255,0.03)' },
                border: { display: false }
            },
            x: {
                grid: { display: false },
                border: { display: false }
            }
        }
      }
    });
  }

  // --- DOUGHNUT CHART ---
  let doughChart = null;
  const doughEl = document.getElementById("emojiDoughnut");
  if (doughEl) {
    doughChart = new Chart(doughEl, {
      type: "doughnut",
      data: {
        labels,
        datasets: [{
          data: counts,
          backgroundColor: bgColors,
          borderColor: "rgba(15, 23, 41, 0.8)", // Match card bg
          borderWidth: 2,
          hoverOffset: 4
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '75%',
        plugins: { 
            legend: { 
                position: "right",
                labels: { usePointStyle: true, padding: 20 }
            } 
        },
      },
    });
  }

  // --- LIVE UPDATE LOGIC ---
  
  const updateChartsAndStats = async () => {
    try {
        const query = getQueryParams();
        const res = await fetch(`api/stats.php?${query}`);
        const json = await res.json();
        
        if (!json || !json.ok || !json.data) return;
        
        const d = json.data;
        
        // Update DOM Stats
        const avgEl = document.querySelector('.statValue:first-of-type'); // Assuming order
        if (avgEl) avgEl.textContent = Number(d.avgRating).toFixed(2); // e() is PHP, here just text
        
        const totalEl = document.querySelectorAll('.statValue')[1];
        if (totalEl) totalEl.textContent = d.totalCount;

        // Update Charts
        if (barChart) {
            barChart.data.datasets[0].data = d.emojiCounts;
            barChart.update();
        }
        if (doughChart) {
            doughChart.data.datasets[0].data = d.emojiCounts;
            doughChart.update();
        }
        if (trendChart && d.trend) {
            trendChart.data.labels = d.trend.labels;
            trendChart.data.datasets[0].data = d.trend.data;
            trendChart.update();
            
            const trendTitle = document.getElementById('trendTitle');
            if (trendTitle && d.trend.title) trendTitle.textContent = d.trend.title;
        }

        // Update Table
        if (d.feedbacks && d.feedbacks.length > 0) {
            updateTable(d.feedbacks);
        }
    } catch (e) {
        console.error("Failed to update stats", e);
    }
  };

  const updateTable = (rows) => {
      const tbody = document.getElementById("adminTableBody");
      if (!tbody) return;
      
      // Simple diff or just replace innerHTML if not too large
      // For 50 rows, replacing innerHTML is fast enough and simplest to avoid complex DOM diffing
      // But we must preserve event listeners? No, event listeners are on tbody (delegated), so we are safe!
      
      const html = rows.map(fb => `
        <tr data-id="${fb.id}">
            <td>${fb.id}</td>
            <td><time datetime="${fb.created_at}">${fb.created_at}</time></td>
            <td class="mono">${fb.emoji}</td>
            <td>${fb.rating}</td>
            <td class="commentCell">${escapeHtml(fb.comment)}</td>
            <td class="actionsCell">
                <button class="btnSmall" type="button" data-action="edit">Edit</button>
                <button class="btnSmall btnDanger" type="button" data-action="delete">Hapus</button>
            </td>
        </tr>
      `).join('');
      
      if (tbody.innerHTML.trim() !== html.trim()) {
        tbody.innerHTML = html;
      }
  };
  
  const escapeHtml = (unsafe) => {
      return (unsafe || "")
         .replace(/&/g, "&amp;")
         .replace(/</g, "&lt;")
         .replace(/>/g, "&gt;")
         .replace(/"/g, "&quot;")
         .replace(/'/g, "&#039;");
  }

  // Expose update function to window so initAdminActions can call it
  window.refreshAdminStats = updateChartsAndStats;
  
  // Initial call to populate trend chart immediately
  updateChartsAndStats();
  
  // Auto-refresh every 5 seconds to catch new data from users
  setInterval(updateChartsAndStats, 5000);
}

function initAdminActions() {
  const tbody = document.getElementById("adminTableBody");
  const msg = document.getElementById("adminMsg");
  if (!tbody) return;

  const postForm = async (url, payload) => {
    const fd = new FormData();
    for (const [k, v] of Object.entries(payload)) fd.set(k, String(v));
    const res = await fetch(url, { method: "POST", body: fd });
    const json = await res.json().catch(() => null);
    return { res, json };
  };

  tbody.addEventListener("click", async (e) => {
    const btn = e.target.closest("button[data-action]");
    if (!btn) return;
    const tr = btn.closest("tr[data-id]");
    if (!tr) return;

    setMsg(msg, "", "");
    const id = tr.getAttribute("data-id");
    const action = btn.getAttribute("data-action");

    if (action === "edit") {
      const cell = tr.querySelector(".commentCell");
      const current = (cell?.textContent || "").trim();
      const next = window.prompt("Edit komentar (maks 200 karakter):", current);
      if (next === null) return;
      const trimmed = next.trim();
      if (!trimmed) {
        setMsg(msg, "Komentar tidak boleh kosong.", "err");
        return;
      }
      if (trimmed.length > 200) {
        setMsg(msg, "Komentar maksimal 200 karakter.", "err");
        return;
      }

      btn.disabled = true;
      try {
        const { res, json } = await postForm("api/update_feedback.php", { id, comment: trimmed });
        if (!res.ok || !json || !json.ok) {
          setMsg(msg, (json && json.message) ? json.message : "Gagal update.", "err");
          return;
        }
        cell.textContent = trimmed;
        setMsg(msg, json.message || "Berhasil update.", "ok");
        if (window.refreshAdminStats) window.refreshAdminStats(); // Update stats!
      } catch {
        setMsg(msg, "Terjadi error koneksi.", "err");
      } finally {
        btn.disabled = false;
      }
    }

    if (action === "delete") {
      const ok = window.confirm("Hapus feedback ini?");
      if (!ok) return;

      btn.disabled = true;
      try {
        const { res, json } = await postForm("api/delete_feedback.php", { id });
        if (!res.ok || !json || !json.ok) {
          setMsg(msg, (json && json.message) ? json.message : "Gagal hapus.", "err");
          return;
        }
        tr.remove();
        setMsg(msg, json.message || "Berhasil hapus.", "ok");
        if (window.refreshAdminStats) window.refreshAdminStats(); // Update stats!
      } catch {
        setMsg(msg, "Terjadi error koneksi.", "err");
      } finally {
        btn.disabled = false;
      }
    }
  });
}

document.addEventListener("DOMContentLoaded", () => {
  const page = document.body?.dataset?.page;
  if (page === "index") initIndex();
  if (page === "admin") {
    initAdminCharts();
    initAdminActions();
  }
});


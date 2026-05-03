import express from "express";
import cors from "cors";
import dotenv from "dotenv";
import multer from "multer";
import fs from "fs";
import pdfParse from "pdf-parse";
import OpenAI from "openai";

dotenv.config();

const app = express();
app.use(cors());
app.use(express.json());

/* =========================
   🔐 OPENAI SETUP
========================= */
const openai = new OpenAI({
  apiKey: process.env.OPENAI_API_KEY
});

/* =========================
   📂 FILE UPLOAD SETUP
========================= */
const upload = multer({ dest: "uploads/" });

/* =========================
   🧠 MEMORY (RAG STORAGE)
========================= */
let documents = [];

/* =========================
   📄 UPLOAD FILE (PDF / IMAGE)
========================= */
app.post("/upload-file", upload.single("file"), async (req, res) => {
  try {
    const file = req.file;

    if (!file) {
      return res.status(400).json({ error: "No file uploaded" });
    }

    // ONLY PDF supported for now
    if (file.mimetype === "application/pdf") {
      const buffer = fs.readFileSync(file.path);
      const data = await pdfParse(buffer);

      const text = data.text;

      // split into chunks
      const chunks = text.match(/(.|[\r\n]){1,800}/g) || [];

      for (let chunk of chunks) {
        const embedding = await getEmbedding(chunk);

        documents.push({
          text: chunk,
          embedding
        });
      }

      fs.unlinkSync(file.path);

      return res.json({
        success: true,
        type: "pdf",
        chunks: chunks.length
      });
    }

    // fallback for images (future OCR)
    fs.unlinkSync(file.path);
    return res.json({
      success: true,
      type: "file",
      message: "File received (OCR not enabled yet)"
    });

  } catch (err) {
    console.error(err);
    res.status(500).json({ error: "Upload failed" });
  }
});

/* =========================
   🧠 EMBEDDINGS
========================= */
async function getEmbedding(text) {
  const res = await openai.embeddings.create({
    model: "text-embedding-3-small",
    input: text
  });

  return res.data[0].embedding;
}

/* =========================
   📊 SIMILARITY SEARCH (RAG)
========================= */
function cosineSimilarity(a, b) {
  let dot = 0, magA = 0, magB = 0;

  for (let i = 0; i < a.length; i++) {
    dot += a[i] * b[i];
    magA += a[i] * a[i];
    magB += b[i] * b[i];
  }

  return dot / (Math.sqrt(magA) * Math.sqrt(magB));
}

async function searchDocs(query) {
  if (documents.length === 0) return "";

  const qEmbedding = await getEmbedding(query);

  const scored = documents.map(d => ({
    text: d.text,
    score: cosineSimilarity(qEmbedding, d.embedding)
  }));

  scored.sort((a, b) => b.score - a.score);

  return scored.slice(0, 3).map(d => d.text).join("\n\n");
}

/* =========================
   ⚡ CHAT STREAM (MAIN AI)
========================= */
app.post("/chat-stream", async (req, res) => {
  const { message, history, tutorMode } = req.body;

  res.setHeader("Content-Type", "text/plain");
  res.setHeader("Transfer-Encoding", "chunked");

  try {
    // 🔥 RAG CONTEXT
    const context = await searchDocs(message);

    const systemPrompt = `
You are Sofia AI, a Kenyan KCSE study assistant.

${tutorMode ? `
🎓 TUTOR MODE ACTIVE:
- Teach step by step
- Explain like a teacher
- Ask guiding questions
- Break problems into small steps
` : ""}

Use these notes if relevant:
${context}

If not in notes, say:
"I couldn't find this in your notes, but here is a general explanation."
`;

    const stream = await openai.chat.completions.create({
      model: "gpt-4o-mini",
      stream: true,
      messages: [
        { role: "system", content: systemPrompt },
        ...(history || []),
        { role: "user", content: message }
      ]
    });

    for await (const chunk of stream) {
      const text = chunk.choices[0]?.delta?.content || "";
      res.write(text);
    }

    res.end();

  } catch (err) {
    console.error(err);
    res.write("Error occurred");
    res.end();
  }
});

/* =========================
   🚀 START SERVER
========================= */
const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
  console.log(`🔥 Sofia AI backend running on port ${PORT}`);
});
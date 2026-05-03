import express from "express";
import cors from "cors";
import dotenv from "dotenv";
import OpenAI from "openai";
import multer from "multer";
import fs from "fs";
import pdfParse from "pdf-parse";

dotenv.config();

const app = express();
app.use(cors());
app.use(express.json());

const openai = new OpenAI({
  apiKey: process.env.OPENAI_API_KEY
});

// 📂 File upload setup
const upload = multer({ dest: "uploads/" });

// 🧠 Temporary in-memory storage (RAG)
let documents = [];

/* =========================
   🔥 EMBEDDING FUNCTION
========================= */
async function embedText(text) {
  const res = await openai.embeddings.create({
    model: "text-embedding-3-small",
    input: text
  });

  return res.data[0].embedding;
}

/* =========================
   📄 PDF UPLOAD ENDPOINT
========================= */
app.post("/upload-pdf", upload.single("file"), async (req, res) => {
  try {
    const filePath = req.file.path;

    // ✅ FIX: define buffer properly
    const buffer = fs.readFileSync(filePath);

    // ✅ FIX: use pdfParse (correct function)
    const data = await pdfParse(buffer);

    const text = data.text;

    // Split into chunks
    const chunks = text.match(/(.|[\r\n]){1,500}/g) || [];

    for (let chunk of chunks) {
      const embedding = await embedText(chunk);

      documents.push({
        text: chunk,
        embedding
      });
    }

    fs.unlinkSync(filePath);

    console.log(`✅ Stored ${chunks.length} chunks`);
    res.json({ message: "PDF processed successfully!" });

  } catch (err) {
    console.error(err);
    res.status(500).json({ error: "PDF processing failed" });
  }
});
function detectSubject(message) {
  const msg = message.toLowerCase();

  if (msg.match(/\d+|x|y|\+|\-|\*|\/|=|solve|equation|algebra/)) {
    return "math";
  }

  if (msg.includes("grammar") || msg.includes("essay") || msg.includes("english") || msg.includes("correct")) {
    return "english";
  }

  if (msg.includes("photosynthesis") || msg.includes("biology") || msg.includes("cell")) {
    return "biology";
  }

  return "general";
}

/* =========================
   🔍 SIMILARITY SEARCH
========================= */
function cosineSimilarity(a, b) {
  let dot = 0, normA = 0, normB = 0;

  for (let i = 0; i < a.length; i++) {
    dot += a[i] * b[i];
    normA += a[i] * a[i];
    normB += b[i] * b[i];
  }

  return dot / (Math.sqrt(normA) * Math.sqrt(normB));
}

async function findRelevantChunks(query) {
  if (documents.length === 0) return [];

  const queryEmbedding = await embedText(query);

  const scored = documents.map(doc => ({
    text: doc.text,
    score: cosineSimilarity(queryEmbedding, doc.embedding)
  }));

  scored.sort((a, b) => b.score - a.score);

  return scored.slice(0, 3).map(s => s.text);
}

/* =========================
   ⚡ STREAMING CHAT (WITH RAG)
========================= */
app.post("/chat-stream", async (req, res) => {
  const { message, history } = req.body;

  res.setHeader("Content-Type", "text/plain");
  res.setHeader("Transfer-Encoding", "chunked");

  try {
    const relevantChunks = await findRelevantChunks(message);
    const context = relevantChunks.join("\n\n");

    const stream = await openai.chat.completions.create({
      model: "gpt-4o-mini",
      messages: [
        {
          role: "system",
          content: `
You are Sofia AI, a smart study assistant for Kenyan secondary students.

Use the student's notes below to answer.

If the answer is NOT in the notes, say:
"I couldn't find this in your notes, but here is a general explanation."

NOTES:
${context}
          `
        },
        ...history,
        { role: "user", content: message }
      ],
      stream: true
    });

    for await (const chunk of stream) {
      const text = chunk.choices[0]?.delta?.content || "";
      res.write(text);
    }

    res.end();

  } catch (err) {
    console.error(err);
    res.write("Error occurred.");
    res.end();
  }
});

/* =========================
   🚀 START SERVER
========================= */
const PORT = process.env.PORT || 3000;
app.listen(PORT, () => console.log(`🔥 Server running on port ${PORT}`));
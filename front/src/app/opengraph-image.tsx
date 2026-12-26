import { readFile } from "node:fs/promises";
import path from "node:path";
import { ImageResponse } from "next/og";

export const runtime = "nodejs";
export const alt = "ShaloTours — Авторские туры по Грузии на русском языке";
export const size = { width: 1200, height: 630 };
export const contentType = "image/png";

export default async function OpenGraphImage() {
  const fontPath = path.join(
    process.cwd(),
    "src",
    "assets",
    "fonts",
    "NotoSans-Bold.ttf"
  );
  const fontData = await readFile(fontPath).catch(() => null);

  return new ImageResponse(
    (
      <div
        style={{
          width: "100%",
          height: "100%",
          display: "flex",
          flexDirection: "column",
          justifyContent: "space-between",
          padding: "56px 64px",
          background:
            "linear-gradient(135deg, #1b2430 0%, #243832 55%, #5c2711 100%)",
          color: "#f9f9fd",
          fontFamily: fontData ? "NotoSans" : "sans-serif",
        }}
      >
        <div
          style={{
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
          }}
        >
          <div
            style={{
              display: "flex",
              alignItems: "center",
              gap: "16px",
            }}
          >
            <div
              style={{
                width: "56px",
                height: "56px",
                borderRadius: "16px",
                background: "#9d3909",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                fontSize: "28px",
                fontWeight: 700,
              }}
            >
              GT
            </div>
            <div style={{ display: "flex", flexDirection: "column" }}>
              <span style={{ fontSize: "28px", fontWeight: 700 }}>
                ShaloTours
              </span>
              <span
                style={{
                  fontSize: "14px",
                  letterSpacing: "0.14em",
                  color: "#ffb59a",
                }}
              >
                GEORGIA TRAVEL
              </span>
            </div>
          </div>

          <div
            style={{
              padding: "10px 20px",
              borderRadius: "999px",
              background: "rgba(255,255,255,0.12)",
              fontSize: "18px",
              fontWeight: 700,
            }}
          >
            Цены в ₾ • Без скрытых комиссий
          </div>
        </div>

        <div style={{ display: "flex", flexDirection: "column", gap: "18px" }}>
          <div
            style={{
              fontSize: "54px",
              lineHeight: 1.12,
              fontWeight: 700,
              maxWidth: "980px",
            }}
          >
            Авторские туры по Грузии на русском языке
          </div>
          <div
            style={{
              fontSize: "24px",
              color: "#d4dce5",
              maxWidth: "880px",
            }}
          >
            Казбеги • Кахетия • Сванетия • Вардзиа • Гастро-туры по Тбилиси
          </div>
        </div>

        <div
          style={{
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
            borderTop: "1px solid rgba(255,255,255,0.18)",
            paddingTop: "24px",
            fontSize: "20px",
            color: "#e6edf4",
          }}
        >
          <span>Лицензированные локальные гиды с 2018 года</span>
          <span style={{ color: "#ffb59a", fontWeight: 700 }}>
            Онлайн-поддержка 24/7
          </span>
        </div>
      </div>
    ),
    {
      ...size,
      fonts: fontData
        ? [{ name: "NotoSans", data: fontData, style: "normal", weight: 700 }]
        : undefined,
    }
  );
}

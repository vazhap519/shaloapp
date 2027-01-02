import { timingSafeEqual } from "node:crypto";
import { revalidatePath } from "next/cache";
import { NextResponse } from "next/server";

interface RevalidateBody {
  secret?: string;
}

export async function POST(request: Request) {
  try {
    const body = (await request.json().catch(() => null)) as RevalidateBody | null;
    const expectedSecret = process.env.REVALIDATE_SECRET;
    const provided = typeof body?.secret === "string" ? Buffer.from(body.secret) : Buffer.alloc(0);
    const expected = Buffer.from(expectedSecret ?? "");

    if (!expectedSecret || expectedSecret === "geotours-revalidate" || expectedSecret === "change-me-in-production" || provided.length !== expected.length || !timingSafeEqual(provided, expected)) {
      return NextResponse.json(
        { revalidated: false, message: "Invalid secret" },
        { status: 401 }
      );
    }

    revalidatePath("/", "layout");

    return NextResponse.json({
      revalidated: true,
      timestamp: new Date().toISOString(),
    });
  } catch {
    return NextResponse.json(
      { revalidated: false, message: "Revalidation error" },
      { status: 500 }
    );
  }
}

import { revalidatePath } from "next/cache";
import { NextResponse } from "next/server";

interface RevalidateBody {
  secret?: string;
}

export async function POST(request: Request) {
  try {
    const body = (await request.json().catch(() => ({}))) as RevalidateBody;
    const expectedSecret =
      process.env.REVALIDATE_SECRET ?? "geotours-revalidate";

    if (body.secret && body.secret !== expectedSecret) {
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

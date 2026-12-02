import { resolveDatabaseConfig } from "../database-config";
resolveDatabaseConfig();
import { PrismaClient } from "@prisma/client";
import dotenv from "dotenv";
import { resolve } from "node:path";

dotenv.config({ path: resolve(__dirname, "../../../.env") });
const db = new PrismaClient();
const names = new Intl.DisplayNames(["en"], { type: "region" });
// UN M49 geographic grouping, with TW included as an ISO alpha-2 entry.
const groups = {
  Africa: "DZ AO BJ BW BF BI CV CM CF TD KM CG CD DJ EG GQ ER SZ ET GA GM GH GN GW CI KE LS LR LY MG MW ML MR MU YT MA MZ NA NE NG RE RW SH ST SN SC SL SO ZA SS SD TZ TG TN UG EH ZM ZW IO TF",
  Europe: "AL AD AT BY BE BA BG HR CZ DK EE FO FI FR DE GI GR GG VA HU IS IE IM IT JE LV LI LT LU MT MD MC ME NL MK NO PL PT RO RU SM RS SK SI ES SJ SE CH UA GB AX",
  Asia: "AF AM AZ BH BD BT BN KH CN CY GE HK IN ID IR IQ IL JP JO KZ KP KR KW KG LA LB MO MY MV MN MM NP OM PK PS PH QA SA SG LK SY TW TJ TH TL TR TM AE UZ VN YE",
  "North America": "AI AG AW BS BB BZ BM BQ VG CA KY CR CU CW DM DO SV GL GD GP GT HT HN JM MQ MX MS NI PA PR BL KN LC MF PM VC SX TT TC US VI",
  "South America": "AR BO BR CL CO EC FK GF GY PY PE GS SR UY VE BV",
  Oceania: "AS AU CX CC CK FJ PF GU HM KI MH FM NR NC NZ NU NF MP PW PG PN WS SB TK TO TV UM VU WF",
  Antarctica: "AQ",
};

async function seedGeography() {
  const codes = Object.values(groups).flatMap((group) => group.split(" "));
  if (codes.length !== 249 || new Set(codes).size !== 249)
    throw new Error("Expected 249 unique ISO alpha-2 codes");
  await db.$transaction(async (tx) => {
    for (const [region, group] of Object.entries(groups)) {
      for (const code of group.split(" ")) {
        const flag = String.fromCodePoint(...Array.from(code, (letter) => letter.charCodeAt(0) + 127397));
        const country = await tx.country.upsert({
          where: { code },
          create: { code, name: names.of(code) ?? code, flag },
          update: {},
        });
        const existing = await tx.region.findFirst({ where: { countryId: country.id, name: region } });
        if (!existing) await tx.region.create({ data: { countryId: country.id, name: region } });
      }
    }
  }, { timeout: 60000 });
  console.log("Verified reference geography for 249 ISO codes.");
}

seedGeography().catch((error) => {
  console.error(error instanceof Error ? error.message : "Geography seed failed");
  process.exitCode = 1;
}).finally(() => db.$disconnect());

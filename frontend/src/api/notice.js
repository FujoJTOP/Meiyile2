import { get, unwrapApiData } from "./client";

export function fetchLatestNotice(config = {}) {
  return get("/notice/latest", null, config).then((response) =>
    unwrapApiData(response)
  );
}

import { get, unwrapApiData } from "./client";

export function fetchDashboard(config = {}) {
  return get("/dashboard", null, config).then((response) =>
    unwrapApiData(response)
  );
}

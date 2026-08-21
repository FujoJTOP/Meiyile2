import { del, get, post, put, unwrapApiData } from "./client";

export function fetchUnitCategories(config = {}) {
  return get("/unit-categories", null, config).then((response) =>
    unwrapApiData(response)
  );
}

export function createUnitCategory(data, config = {}) {
  return post("/unit-categories", data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function updateUnitCategory(id, data, config = {}) {
  return put(`/unit-categories/${id}`, data, config).then((response) =>
    unwrapApiData(response)
  );
}

export function deleteUnitCategory(id, config = {}) {
  return del(`/unit-categories/${id}`, null, config).then((response) =>
    unwrapApiData(response)
  );
}

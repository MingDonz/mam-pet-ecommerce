import { useCallback, useEffect, useState } from "react";
import { api, errorMessage } from "./client";

export default function useQuery(url) {
  const [state, setState] = useState({
    url: null,
    data: null,
    loading: true,
    error: "",
  });
  const [version, setVersion] = useState(0);
  const refresh = useCallback(() => {
    setState((current) => ({ ...current, loading: true }));
    setVersion((value) => value + 1);
  }, []);

  useEffect(() => {
    const controller = new AbortController();
    api
      .get(url, { signal: controller.signal })
      .then(({ data }) => {
        setState({ url, data, loading: false, error: "" });
      })
      .catch((error) => {
        if (!controller.signal.aborted)
          setState({
            url,
            data: null,
            loading: false,
            error: errorMessage(error),
          });
      });
    return () => controller.abort();
  }, [url, version]);

  return { ...state, loading: state.loading || state.url !== url, refresh };
}

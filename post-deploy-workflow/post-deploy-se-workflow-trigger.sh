#!/bin/bash

# Parse arguments
for arg in "$@"
do
    case $arg in
        --deploy-file=*)
        DEPLOY_FILE="${arg#*=}"
        shift
        ;;
        --demo-shop-type=*)
        DEMO_SHOP_TYPE="${arg#*=}"
        shift
        ;;
        --npm-command=*)
        NPM_COMMAND="${arg#*=}"
        shift
        ;;
        --github-workflow-runner-bearer-token=*)
        GITHUB_WORKFLOW_RUNNER_BEARER_TOKEN="${arg#*=}"
        shift
        ;;
        --github-workflow-runner-org-name=*)
        GITHUB_WORKFLOW_RUNNER_ORG_NAME="${arg#*=}"
        shift
        ;;
        --github-workflow-runner-repository=*)
        GITHUB_WORKFLOW_RUNNER_REPOSITORY="${arg#*=}"
        shift
        ;;
    esac
done

if [ -z "$DEPLOY_FILE" ]; then
    echo "Error: --deploy-file is not specified"
    exit 1
fi

if [ -z "$DEMO_SHOP_TYPE" ]; then
    echo "Error: --demo-shop-type is not specified"
    exit 1
fi

if [ -z "$NPM_COMMAND" ]; then
    echo "Error: --npm-command is not specified"
    exit 1
fi

if [ -z "$GITHUB_WORKFLOW_RUNNER_BEARER_TOKEN" ]; then
    echo "Error: --github-workflow-runner-bearer-token is not specified"
    exit 1
fi

if [ -z "$GITHUB_WORKFLOW_RUNNER_ORG_NAME" ]; then
    echo "Error: --github-workflow-runner-org-name is not specified"
    exit 1
fi

if [ -z "$GITHUB_WORKFLOW_RUNNER_REPOSITORY" ]; then
    echo "Error: --github-workflow-runner-repository is not specified"
    exit 1
fi


# Collect every endpoint of the "groups:" section as "application|host|entry-point".
# Supports both deploy.yml layouts:
#   - one application per endpoint (e.g. deploy.spryker-icp.yml), where the
#     entry-point is usually omitted;
#   - several endpoints per application, each identified by an explicit
#     "entry-point:" (e.g. deploy.spryker-sedemo02.yml).
ENDPOINTS=$(awk '
    function indent_of(s) { match(s, /^ */); return RLENGTH }
    function value_of(s) {
        sub(/^[^:]*:[ \t]*/, "", s); sub(/[ \t]+#.*$/, "", s); gsub(/["\047]/, "", s)
        return s
    }
    function flush() { if (host != "") print app "|" host "|" ep; host = ""; ep = "" }

    # Top-level key: entering or leaving the groups section
    /^[^ \t#]/ { flush(); in_groups = ($0 ~ /^groups:/); in_ep = 0; app = ""; next }
    !in_groups { next }
    /^[ \t]*(#.*)?$/ { next }
    {
        ind = indent_of($0)
        if (in_ep && ind <= ep_ind) { flush(); in_ep = 0 }

        if ($0 ~ /^[ \t]*application:/) { app = value_of($0); next }
        if ($0 ~ /^[ \t]*endpoints:[ \t]*$/) { flush(); in_ep = 1; ep_ind = ind; host_ind = 0; next }

        if (in_ep) {
            if (host_ind == 0 || ind == host_ind) {
                flush()
                host_ind = ind
                h = $0; sub(/^[ \t]*/, "", h); sub(/:([ \t].*)?$/, "", h)
                host = h
            } else if ($0 ~ /^[ \t]*entry-point:/) {
                ep = value_of($0)
            }
        }
    }
    END { flush() }
    ' "$DEPLOY_FILE")

# find_host <application> <entry-point>
# Picks the first endpoint matching, in order of priority:
# 1. the application with the given entry-point;
# 2. the application without an entry-point (one-application-per-endpoint layout);
# 3. the given entry-point under any application (several endpoints per application);
# 4. any endpoint of the application.
# Application matches win over cross-application entry-point matches because
# some files reuse an entry-point elsewhere (e.g. glue-storefront uses "Glue").
find_host() {
    local app_type="$1"
    local entry_point="$2"
    printf '%s\n' "$ENDPOINTS" | awk -F'|' -v app="$app_type" -v ep="$entry_point" '
    $1 == app && $3 == ep && m1 == "" { m1 = $2 }
    $1 == app && $3 == "" && m2 == "" { m2 = $2 }
    $1 != app && $3 == ep && m3 == "" { m3 = $2 }
    $1 == app && m4 == "" { m4 = $2 }
    END { print (m1 != "" ? m1 : m2 != "" ? m2 : m3 != "" ? m3 : m4) }
    '
}

# Extract domain names based on application type / entry point
SPRYKER_BE_HOST=$(find_host "backoffice" "Backoffice")
SPRYKER_MP_HOST=$(find_host "merchant-portal" "MerchantPortal")
SPRYKER_API_HOST=$(find_host "glue" "Glue")
SPRYKER_GLUE_BACKEND_HOST=$(find_host "glue-backend" "GlueBackend")
SPRYKER_GLUE_STOREFRONT_HOST=$(find_host "glue-storefront" "GlueStorefront")
SPRYKER_FE_HOST=$(find_host "yves" "Yves")

BASIC_AUTH_USER=$(awk '
    # Value after "key:", without a trailing "# comment", whitespace or quotes
    function value_of(s) {
        sub(/^[^:]*:[ \t]*/, "", s); sub(/[ \t]+#.*$/, "", s); sub(/[ \t\r]+$/, "", s)
        gsub(/["\047]/, "", s)
        return s
    }
    /engine: basic/ { in_basic=1; next }
    in_basic && /users:/ { in_users=1; next }
    in_users && /username:/ { user=value_of($0) }
    in_users && /password:/ { pass=value_of($0) }
    in_users && user && pass { print user ":" pass; exit }
    ' "$DEPLOY_FILE")

if [ -n "$BASIC_AUTH_USER" ]; then
    SPRYKER_FE_HOST="${BASIC_AUTH_USER}@${SPRYKER_FE_HOST}"
    SPRYKER_BE_HOST="${BASIC_AUTH_USER}@${SPRYKER_BE_HOST}"
    SPRYKER_MP_HOST="${BASIC_AUTH_USER}@${SPRYKER_MP_HOST}"
fi

CODEBUILD_BUILD_ID=${CODEBUILD_BUILD_ID}

SPRYKER_VARS="CODEBUILD_BUILD_ID DEMO_SHOP_TYPE NPM_COMMAND SPRYKER_BE_HOST SPRYKER_MP_HOST SPRYKER_API_HOST SPRYKER_GLUE_BACKEND_HOST SPRYKER_GLUE_STOREFRONT_HOST SPRYKER_FE_HOST"

# Prepare the client payload
client_payload='{"workflow":"true"'

# Add SPRYKER_ environment variables to the client payload
for var in $SPRYKER_VARS; do
    value=${!var}
    client_payload+=',"'"$var"'":"'"$value"'"'
done

client_payload+='}'

curl -L \
  -X POST \
  -H "Accept: application/vnd.github+json" \
  -H "Authorization: Bearer ${GITHUB_WORKFLOW_RUNNER_BEARER_TOKEN}" \
  -H "X-GitHub-Api-Version: 2022-11-28" \
  https://api.github.com/repos/${GITHUB_WORKFLOW_RUNNER_ORG_NAME}/${GITHUB_WORKFLOW_RUNNER_REPOSITORY}/dispatches \
  -d '{"event_type":"post-deploy-se-workflow","client_payload":'"$client_payload"'}'

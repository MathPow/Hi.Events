import {UseFormReturnType} from "@mantine/form";
import {showError} from "../utilites/notifications";
import {t} from "@lingui/macro";

type ErrorResponse = {
    response?: {
        data?: {
            errors?: Record<string, string | string[]>;
        };
        status?: number;
    };
};

// Laravel renvoie une liste de messages par champ: le formulaire n'en montre que le premier,
// sinon ils s'affichent colles bout a bout.
export const firstFieldErrors = (errors: Record<string, string | string[]>): Record<string, string> =>
    Object.fromEntries(Object.entries(errors).map(([field, messages]) => [
        field,
        Array.isArray(messages) ? messages[0] : messages,
    ]));

export const useFormErrorResponseHandler = () => {
    return (
        form: UseFormReturnType<any>,
        error: ErrorResponse | any,
        errorMessage = t`Please check the provided information is correct`
    ) => {
        if (error?.response?.data?.errors) {
            form.setErrors(firstFieldErrors(error.response.data.errors));
        }

        if (error?.response?.status && error.response.status >= 500) {
            showError((
                <>
                    <p>
                        {t`There was an error processing your request. Please try again.`}
                    </p>
                    <p style={{fontSize: '0.8rem', color: '#ccc'}}>
                        Error: {error.response.status}
                    </p>
                    {error.response.data?.message && (
                        <p style={{fontSize: '0.8rem', color: '#ccc'}}>
                            {error.response.data.message}
                        </p>
                    )}
                </>
            ));
            return;
        }

        if (error?.response?.status && error.response.status >= 400) {
            showError(errorMessage);
            return;
        }

        showError(t`An unexpected error occurred. Please try again.`);
    };
};
